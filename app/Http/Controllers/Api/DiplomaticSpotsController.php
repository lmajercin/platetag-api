<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * B-34 Codes Spotter — diplomatic plate code tracking endpoints.
 *
 * All routes require auth:sanctum middleware.
 * Valid plate IDs: 10950 (Consul), 10951 (Diplomat).
 *
 * @Audit B-34 compliance (2026-12-02):
 * - BLOCK-2/BLOCK-3: Every query scoped with user_id = $request->user()->id
 * - BLOCK-4: user_id ALWAYS from $request->user()->id — never from request body
 * - BLOCK-5: spotted_at set server-side to Carbon::now() — never from client
 * - R-1: plate_id validated as in:10950,10951
 * - R-2: country_code validated against full OFM code list
 * - R-6: Routes use throttle:api (120/min) — matches discover endpoint tier
 * - R-7: POST is idempotent — duplicate returns 200 with existing record
 * - R-8: No Eloquent model — raw DB queries prevent accidental mass-assignment exposure
 */
class DiplomaticSpotsController extends Controller
{
    /**
     * Valid diplomatic plate IDs for the Codes Spotter feature.
     * Only these two plates unlock the companion checklist.
     */
    private const VALID_PLATE_IDS = [10950, 10951];

    /**
     * Valid OFM 2-letter country codes from ofmCodes.ts (2026-12-02 research).
     * Source: US State Dept OFM codes (pre-2010 series, historical research data).
     */
    private const VALID_OFM_CODES = [
        'AA','AB','AC','AF','AH','AJ','AK','AQ','AU','AV','AW',
        'BL','BW','BY','BZ',
        'CB','CC','CG','CK','CM','CN','CS','CT','CU','CV','CW','CX','CY',
        'DA','DB','DC','DD','DF','DG','DH','DI','DJ','DK','DL','DM','DN','DP','DR','DZ',
        'FF','FG','FH','FI','FJ','FK','FL','FM','FN','FP','FR','FS','FT','FV','FW','FX','FZ',
        'GC','GD','GE','GG','GM','GN','GP','GQ','GX','GY',
        'HB','HD','HL','HM','HN','HV','HW','HX','HY','HZ',
        'JB','JC','JD','JF','JG','JH','JJ','JK','JM','JP','JQ','JS','JT','JY',
        'KB','KD','KG','KH','KJ','KK','KL','KM','KN','KP','KQ','KR','KS','KT','KU','KV','KW','KX',
        'LC','LD','LG','LH','LJ','LK','LR','LW',
        'MF','MG','MK','ML','MN','MP','MQ','MW',
        'NA','NB','NC','ND','NQ','NX',
        'PA','PB','PC','PD','PF','PG','PH','PI','PK','PL','PM','PR','PS','PV',
        'QA','QD','QL','QM','QN','QP','QQ','QR','QS','QT','QU','QV','QW','QX','QZ',
        'RB','RC','RD','RL','RM','RV',
        'SF','SG','ST',
        'TC','TF','TG','TH','TK','TL','TM','TN','TP','TR','TT','TU','TV','TW','TX','TY','TZ',
        'UA','UF','UH','UX',
        'VF','VG','VH','VJ','VK','VL','VM',
        'WB','WD','WM','WZ',
        'XF','XZ',
        'YA','YG','YJ','YK','YM','YR','YT','YY','YZ',
        'YU',
        'GG','PS','WM',
    ];

    /**
     * GET /auth/collection/diplomatic-spots/{plateId}
     *
     * Returns all OFM codes the authenticated user has spotted for the given plate.
     * BLOCK-2: Scoped to request user — never returns another user's spots.
     */
    public function index(Request $request, int $plateId): JsonResponse
    {
        // R-1: plate_id must be a valid diplomatic plate
        if (! in_array($plateId, self::VALID_PLATE_IDS, true)) {
            return response()->json(['message' => 'Invalid plate.'], 404);
        }

        // BLOCK-2: user_id always from authenticated session
        $userId = $request->user()->id;

        $spots = DB::table('user_diplomatic_spots')
            ->where('user_id', $userId)   // BLOCK-2
            ->where('plate_id', $plateId)
            ->orderBy('country_code')
            ->pluck('country_code');

        return response()->json([
            'plate_id'  => $plateId,
            'spotted'   => $spots,
            'count'     => $spots->count(),
        ]);
    }

    /**
     * POST /auth/collection/diplomatic-spots
     *
     * Marks an OFM code as spotted for the authenticated user.
     * Idempotent — duplicate requests return 200 with the existing record (R-7).
     *
     * Body: { plate_id: int, country_code: string }
     *
     * BLOCK-4: user_id set server-side only.
     * BLOCK-5: spotted_at set server-side only.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            // R-1: plate_id must be one of the two diplomatic plate IDs
            'plate_id'     => ['required', 'integer', 'in:' . implode(',', self::VALID_PLATE_IDS)],
            // R-2: country_code must be a known OFM 2-letter code
            'country_code' => ['required', 'string', 'size:2', 'in:' . implode(',', array_unique(self::VALID_OFM_CODES))],
        ]);

        // BLOCK-4: user_id ALWAYS from authenticated session — never $validated or $request->input()
        $userId    = $request->user()->id;
        $plateId   = (int) $validated['plate_id'];
        $code      = strtoupper($validated['country_code']);
        // BLOCK-5: spotted_at is server-set — Carbon::now() — never from client
        $spottedAt = Carbon::now();

        // R-7: Idempotent — use firstOrCreate logic via insertOrIgnore + re-fetch
        DB::table('user_diplomatic_spots')->insertOrIgnore([
            'user_id'      => $userId,       // BLOCK-4
            'plate_id'     => $plateId,
            'country_code' => $code,
            'spotted_at'   => $spottedAt,    // BLOCK-5
            'created_at'   => $spottedAt,
            'updated_at'   => $spottedAt,
        ]);

        // Always return the current record (idempotent 200 whether inserted or already existed)
        $spot = DB::table('user_diplomatic_spots')
            ->where('user_id', $userId)   // BLOCK-2 (defense in depth)
            ->where('plate_id', $plateId)
            ->where('country_code', $code)
            ->first();

        return response()->json([
            'plate_id'     => $spot->plate_id,
            'country_code' => $spot->country_code,
            'spotted_at'   => $spot->spotted_at,
        ], 200);
    }

    /**
     * DELETE /auth/collection/diplomatic-spots/{plateId}/{code}
     *
     * Removes a spotted code for the authenticated user.
     * Returns 404 if no matching spot exists for this user (consistent with CollectionController::destroy).
     *
     * BLOCK-3: user_id scoped — cannot delete another user's spots.
     */
    public function destroy(Request $request, int $plateId, string $code): JsonResponse
    {
        // R-1: plate_id must be valid
        if (! in_array($plateId, self::VALID_PLATE_IDS, true)) {
            return response()->json(['message' => 'Invalid plate.'], 404);
        }

        // R-2: code must be a known OFM code
        $code = strtoupper($code);
        if (! in_array($code, array_unique(self::VALID_OFM_CODES), true)) {
            return response()->json(['message' => 'Invalid code.'], 404);
        }

        // BLOCK-3: user_id scoped — only deletes the authenticated user's own spots
        $userId  = $request->user()->id;
        $deleted = DB::table('user_diplomatic_spots')
            ->where('user_id', $userId)   // BLOCK-3
            ->where('plate_id', $plateId)
            ->where('country_code', $code)
            ->delete();

        if ($deleted === 0) {
            // Return 404 (not 403) — consistent with CollectionController::destroy()
            return response()->json(['message' => 'Spot not found.'], 404);
        }

        return response()->json(['message' => 'Spot removed.'], 200);
    }
}
