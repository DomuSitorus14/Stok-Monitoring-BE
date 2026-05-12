<?php

namespace App\Http\Controllers;

use App\Models\EoqRopData;
use App\Models\Product;
use Illuminate\Http\Request;

class EoqRopController extends Controller
{
    public function index()
    {
        return response()->json([
            'status' => 'success',
            'data' => EoqRopData::with('product')->get()
        ]);
    }

    public function calculate(Request $request)
    {
        $data = $request->validate([
            'product_id' => 'required|exists:products,id',
            'monthly_demand' => 'required|numeric',
            'ordering_cost' => 'required|numeric',
            'holding_cost' => 'required|numeric',
            'lead_time_days' => 'required|numeric',
            'safety_stock' => 'required|numeric',
        ]);

        // EOQ = sqrt( (2 * D * S) / H )
        // D = Annual Demand (monthly * 12)
        $D = $data['monthly_demand'] * 12;
        $S = $data['ordering_cost'];
        $H = $data['holding_cost'];
        
        $eoq = sqrt((2 * $D * $S) / $H);

        // ROP = (demand per day * lead time) + safety stock
        $demandPerDay = $D / 365;
        $rop = ($demandPerDay * $data['lead_time_days']) + $data['safety_stock'];

        $eoqRop = EoqRopData::updateOrCreate(
            ['product_id' => $data['product_id']],
            array_merge($data, [
                'eoq_result' => $eoq,
                'rop_result' => $rop
            ])
        );

        return response()->json([
            'status' => 'success',
            'data' => $eoqRop
        ]);
    }

    public function destroy($id)
    {
        $eoq = EoqRopData::find($id);
        if ($eoq) {
            $eoq->delete();
            return response()->json(['status' => 'success', 'message' => 'Data deleted successfully']);
        }
        return response()->json(['status' => 'error', 'message' => 'Data not found'], 404);
    }
}
