<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Review;
use App\Models\RewardEvent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReviewController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('status', 'pending');
        $query = Review::query()->with(['product.brand', 'product.coverImage', 'user']);

        if ($status !== 'all') {
            $query->where('status', $status);
        }

        $counts = Review::query()->selectRaw('status, COUNT(*) as c')->groupBy('status')->pluck('c', 'status');

        return view('admin.reviews', [
            'reviews' => $query->latest()->paginate(15)->withQueryString(),
            'status' => $status,
            'counts' => $counts,
        ]);
    }

    public function approve(Review $review): RedirectResponse
    {
        if ($review->status === 'approved') {
            return back()->with('error', 'Review is already published.');
        }

        $review->update(['status' => 'approved']);

        // Approved reviews earn reward points (10 pts, once)
        $already = RewardEvent::query()
            ->where('user_id', $review->user_id)
            ->where('type', 'review')
            ->where('subject_type', Review::class)
            ->where('subject_id', $review->id)
            ->exists();
        if (! $already) {
            RewardEvent::query()->create([
                'user_id' => $review->user_id,
                'type' => 'review',
                'points' => 10,
                'subject_type' => Review::class,
                'subject_id' => $review->id,
                'description' => 'Review published on '.$review->product?->name,
            ]);
            $review->user?->increment('reward_points', 10);
        }

        return back()->with('success', 'Review published — it is now visible on the product page and the customer earned 10 points.');
    }

    public function reject(Review $review): RedirectResponse
    {
        if ($review->status === 'approved') {
            return back()->with('error', 'Un-publish is not supported yet — reject before approval or contact dev.');
        }

        $review->update(['status' => 'rejected']);

        return back()->with('success', 'Review rejected — hidden from the product page.');
    }

    public function destroy(Review $review): RedirectResponse
    {
        $name = $review->product?->name;
        $review->delete();

        return redirect()->route('admin.reviews')
            ->with('success', 'Review on '.$name.' permanently deleted.');
    }
}
