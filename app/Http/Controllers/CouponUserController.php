<?php

namespace App\Http\Controllers;

use App\Http\Requests\Auth\StoreCouponUserRequest;
use App\Http\Requests\Auth\UpdateCouponUserRequest;
use App\Models\CouponUser;

class CouponUserController extends Controller
{
    public function index()
    {
        return response()->json(CouponUser::with('user', 'coupon')->get());
    }

    public function show($id)
    {
        return response()->json(CouponUser::with('user', 'coupon')->findOrFail($id));
    }

    public function store(StoreCouponUserRequest $request)
    {
        $record = CouponUser::create($request->validated());
        return response()->json($record, 201);
    }

    public function update(UpdateCouponUserRequest $request, $id)
    {
        $record = CouponUser::findOrFail($id);
        $record->update($request->validated());
        return response()->json($record);
    }

    public function destroy($id)
    {
        $record = CouponUser::findOrFail($id);
        $record->delete();
        return response()->json(['message' => 'Coupon usage record deleted successfully.']);
    }
}
