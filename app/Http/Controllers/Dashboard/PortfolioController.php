<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Portfolio;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\QueryException;
use Exception;
use Illuminate\Support\Facades\Validator;


class PortfolioController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): JsonResponse
    {
        try{
            $perPage = $request->query('per_page', 25);
            $searchQuery = $request->query('search');

            $query = Portfolio::orderBy('order_no', 'ASC');

            if ($searchQuery) {
                $query->where('title', 'like', '%' . $searchQuery . '%');
            }

            $portfolio = $query->paginate($perPage);

            return response()->json($portfolio, 200);
        }catch(QueryException $e){
            DB::rollBack();
            return response()->json(['DB error' => $e->getMessage()], 500);
        }catch(Exception $e){
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * Show the form for creating a new resource.
     */


    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): JsonResponse
    {
        try{
            $validator = Validator::make(request()->all(),[
                'title' => 'required',
                'category_id' => 'required|exists:categories,id',
                'images' => 'required|array|min:1',
                'tags' => 'required|array|min:1',
            ],[
                'title.required' => 'Title is required',
                'description.required' => 'Description is required',
                'images.required' => 'Image is required',
                'images.array' => 'Images must be an array',
                'images.min' => 'At least one image is required',
            ]);

            if ($validator->fails()) throw new Exception($validator->errors()->first(), 400);

            // STORE IMAGES 
            $images = [];
            if ($request->hasFile('images')) {
            foreach($request->images as $image){
                    $image_name = 'item' . time() . '-' . $request->category_id . '.' . $image->getClientOriginalExtension();
                    $image->move(public_path('portfolio-images'), $image_name);
                    $img = 'portfolio-images/' . $image_name;
                    array_push($images, $img);
                }
            }


            $portfolio = Portfolio::create([
                'title' => $request->title,
                'category_id' => $request->category_id,
                'images' => json_encode($request->images),
                'tags' => json_encode($request->tags),
                'order_no' => Portfolio::max('order_no') + 1,
            ]);
            return response()->json(['message' => 'Portfolio created successfully', 'portfolio' => $portfolio], 200);
            
        }catch(Exception $e){
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id): JsonResponse
    {
        try{
            $portfolio = Portfolio::findOrFail($id);
            return response()->json($portfolio, 200);
        }catch(Exception $e){
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }


    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        try{
            $validator = Validator::make(request()->all(),[
                'title' => 'required',
                'category_id' => 'required|exists:categories,id',
                'images' => 'required|array|min:1',
                'tags' => 'required|array|min:1',
            ],[
                'title.required' => 'Title is required',
                'description.required' => 'Description is required',
                'images.required' => 'Image is required',
                'images.array' => 'Images must be an array',
                'images.min' => 'At least one image is required',
            ]);

            if ($validator->fails()) throw new Exception($validator->errors()->first(), 400);
            $portfolio = Portfolio::findOrFail($id);

            // upload new images and unlink old images
            $images = [];
            if ($request->hasFile('images')) {
                foreach($request->images as $image){
                    $image_name = 'item' . time() . '-' . $request->category_id . '.' . $image->getClientOriginalExtension();
                    $image->move(public_path('portfolio-images'), $image_name);
                    $img = 'portfolio-images/' . $image_name;
                    array_push($images, $img);
                }
                // unlink old images
                $oldImages = json_decode($portfolio->images);
                if (is_array($oldImages)) {
                    foreach($oldImages as $oldImage){
                        if (file_exists(public_path($oldImage))) {
                            unlink(public_path($oldImage));
                        }
                    }
                }
            } else{
                $images = json_decode($portfolio->images);
            }
            $portfolio->update([
                'title' => $request->title,
                'category_id' => $request->category_id,
                'images' => json_encode($request->images),
                'tags' => json_encode($request->tags),
            ]);
            return response()->json(['message' => 'Portfolio updated successfully', 'portfolio' => $portfolio], 200);
        }catch(Exception $e){
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }

    public function reorder(Request $request): JsonResponse
    {
        try{
            $validator = Validator::make($request->all(),[
                'ordered_ids' => 'required|array|min:1',
            ],[
                'ordered_ids.required' => 'Ordered IDs are required',
                'ordered_ids.array' => 'Ordered IDs must be an array',
                'ordered_ids.min' => 'At least one ID is required',
            ]);

            if ($validator->fails()) throw new Exception($validator->errors()->first(), 400);

            $orderedIds = $request->ordered_ids;

            foreach($orderedIds as $index => $id){
                Portfolio::where('id', $id)->update(['order_no' => $index + 1]);
            }

            return response()->json(['message' => 'Portfolio reordered successfully'], 200);

        }catch(Exception $e){
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }
}
