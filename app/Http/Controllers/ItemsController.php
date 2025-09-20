<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Items;
use App\Models\Material;
use App\Models\StoreQuantity;
use App\Models\Unit;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class ItemsController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        if (!Gate::allows('page-access', [4, 'view'])) {
            abort(403);
        }

        $items = DB::table('items')
            -> join('categories', 'items.category_id', '=', 'categories.id')
            -> select('items.*', 'categories.name as category')
            -> get();

        $categories = Category::all();
        $units = Unit::all();
        return view('admin.Items.index', compact('items' , 'categories', 'units'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        if($request -> id == 0){
            $request->validate([
                    'code' => 'required|unique:items,code',
                    'name' => 'required|unique:items,name',
                    'category_id' => 'required',
                ]
                , [
                    'code.required' => __('main.code_required'),
                    'code.unique'   => __('main.code_unique'),
                    'name.required' => __('main.name_required'),
                    'name.unique'   => __('main.name_unique'),
                    'category_id.required' => __('main.category_required'),
                ]
            );
            Items::create([
                'code' => $request -> code,
                'barcode' => $request -> barcode ,
                'name' => $request -> name,
                'unit_id' => 0 ,
                'category_id' => $request -> category_id ,
                'cost' => $request -> cost ?? 0,
                'price' => $request -> price ?? 0,
                'details' => $request -> details ?? "",
                'user_ins' => Auth::user()->id,
                'user_upd' => 0
            ]);

            return redirect()->route('items') -> with('success', __('main.saved'));

        } else {
            return $this -> update($request);
        }
    }

    /**
     * Display the specified resource.
     *
     * @param  \App\Models\Items  $items
     * @return \Illuminate\Http\Response
     */
    public function show($id , $store_id = null)
    {
        if($store_id == null) {
            $item = Items::find($id);

        } else {
            $item = DB::table('store_quantities')
                ->join('items', 'store_quantities.item_id', '=', 'items.id')
                ->where('store_quantities.store_id', $store_id)
                ->where('store_quantities.item_id', $id)
                ->get([
                    'items.*' ,
                    'store_quantities.store_id as store_id',
                    DB::raw('store_quantities.balance + store_quantities.opening_quantity as total_quantity')
                ]) -> first();
        }
        echo json_encode($item);
        exit();
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  \App\Models\Items  $items
     * @return \Illuminate\Http\Response
     */
    public function edit()
    {
        $items = Items::all();
        $dId = 0;
        if (count($items) > 0) {
            $dId = count($items)  + 1;
        } else {
            $dId = 1;
        }

        $code = str_pad($dId, 4, '0', STR_PAD_LEFT);
        $barcode = $this -> generateUniqueNumber();


        return response()->json([
            'code' => $code,
            'barcode' => $barcode,
        ]);
    }
    function generateUniqueNumber(): string {
            $time = now()->format('ymdHis'); // 12 digits: YYMMDDHHMMSS
            $rand = mt_rand(10, 99);         // 2 random digits
            return substr($time . $rand, 0, 12);
        }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\Items  $items
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request)
    {
        $request->validate([
            'code' => [
                'required',
                Rule::unique('items', 'code')->ignore($request -> id),
            ],
            'name' => [
                'required',
                Rule::unique('items', 'name')->ignore($request -> id),
            ],
        ], [
            'code.required' => __('main.code_required'),
            'code.unique'   => __('main.code_unique'),
            'name.required' => __('main.name_required'),
            'name.unique'   => __('main.name_unique'),
        ]);

        $item = Items::find($request -> id) ;
        if($item){
            $item -> update([
                'code' => $request -> code,
                'barcode' => $request -> barcode ,
                'name' => $request -> name,
                'unit_id' => 0 ,
                'category_id' => $request -> category_id ,
                'cost' => $request -> cost ?? $item -> cost,
                'price' => $request -> price ?? $item -> price,
                'details' => $request -> details ?? $item -> details ,
                'user_upd' => Auth::user()->id
            ]);
            return redirect()->route('items') -> with('success', __('main.updated'));
        }
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\Models\Items  $items
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        $item = Items::find($id);
        if($item){
            $storeQuantity = StoreQuantity::where('item_id', $id) -> get();
            if(count($storeQuantity ) == 0){
                $item -> delete();
                return redirect()->route('items') -> with('success', __('main.deleted'));
            } else {
                return redirect()->route('items') -> with('warning', __('main.can_not_delete'));
            }

        }
    }

    public function itemSelect($id)
    {
        $item = Items::find($id);
        echo json_encode($item);
            exit();
    }


    public function search(Request $request)
    {
        $query = $request->input('q');


        if ($request->has('store')) {
            $store = $request->input('store');

            $results = DB::table('store_quantities')
                ->join('items', 'store_quantities.item_id', '=', 'items.id')
                ->where('store_quantities.store_id', $store)
                ->where(function ($queryBuilder) use ($query) {
                    $queryBuilder->where('items.name', 'like', "%{$query}%")
                        ->orWhere('items.code', 'like', "%{$query}%")
                        ->orWhere('items.barcode', 'like', "%{$query}%");
                })
                ->limit(10)
                ->get([
                    'items.id',
                    'items.name',
                    'items.code',
                    'items.barcode',
                    'store_quantities.store_id',
                    DB::raw('store_quantities.balance + store_quantities.opening_quantity as total_quantity')
                ]);


        } else {
            $results = Items::where('name', 'like', "%{$query}%")
                ->orWhere('code', 'like', "%{$query}%")
                ->orWhere('barcode', 'like', "%{$query}%")
                ->limit(10)
                ->get(['id', 'name', 'code' , 'barcode']);
        }



        return response()->json($results);
    }

    public function printBarcode($id)
    {
        $item = Items::findOrFail($id);

        return view('admin.items.print-barcode', compact('item'));
    }
}
