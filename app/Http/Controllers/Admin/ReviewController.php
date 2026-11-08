<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Clinic;
use App\Models\Review;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReviewController extends Controller
{
    /**
     * Display a listing of clinic reviews with filters and moderation actions.
     */
    public function index(Request $request): View
    {
        $rating      = $request->query('rating');
        $clinicId    = $request->query('clinic_id');
        $status      = $request->query('status'); // published, hidden, all
        $search      = $request->query('search');

        $query = Review::with(['patient', 'clinic', 'appointment'])->latest();

        if ($rating) {
            if ($rating === 'negative') {
                $query->where('rating', '<=', 2);
            } else {
                $query->where('rating', (int) $rating);
            }
        }

        if ($clinicId) {
            $query->where('clinic_id', $clinicId);
        }

        if ($status === 'published') {
            $query->where('is_published', true);
        } elseif ($status === 'hidden') {
            $query->where('is_published', false);
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('comment', 'like', "%{$search}%")
                  ->orWhereHas('patient', function ($p) use ($search) {
                      $p->where('name', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");
                  });
            });
        }

        $reviews = $query->paginate(15)->withQueryString();

        $stats = [
            'total_reviews'    => Review::count(),
            'avg_rating'       => round((float) Review::avg('rating'), 1),
            'negative_reviews' => Review::where('rating', '<=', 2)->count(),
            'hidden_reviews'   => Review::where('is_published', false)->count(),
        ];

        $clinics = Clinic::where('status', 'active')->orderBy('name')->get(['id', 'name']);

        return view('admin.reviews.index', compact('reviews', 'stats', 'clinics', 'rating', 'clinicId', 'status', 'search'));
    }

    /**
     * Toggle published / hidden visibility of a review.
     */
    public function togglePublish(Request $request, Review $review): JsonResponse|RedirectResponse
    {
        $review->update([
            'is_published' => ! $review->is_published,
        ]);

        $message = $review->is_published ? 'تم إظهار التقييم ونشره للجمهور.' : 'تم إخفاء التقييم الكيدي بنجاح.';

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success'      => true,
                'is_published' => $review->is_published,
                'message'      => $message,
            ]);
        }

        toastr()->success($message);
        return back();
    }

    /**
     * Update review moderation note or reason.
     */
    public function updateModeration(Request $request, Review $review): RedirectResponse
    {
        $validated = $request->validate([
            'moderation_note' => ['nullable', 'string', 'max:500'],
            'is_published'    => ['required', 'boolean'],
        ]);

        $review->update($validated);

        toastr()->success('تم حفظ ملاحظات الرقابة على التقييم بنجاح.');
        return back();
    }

    /**
     * Remove malicious review permanently.
     */
    public function destroy(Review $review): RedirectResponse
    {
        $review->delete();

        toastr()->success('تم حذف التقييم نهائياً.');
        return redirect()->route('admin.reviews.index');
    }
}
