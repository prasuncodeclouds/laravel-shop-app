<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use App\Models\NotifySubscription;
use Illuminate\Support\Facades\Mail;
use App\Mail\BackInStockMail;
use Illuminate\Support\Facades\Http;

class NotifyController extends Controller
{
  // public function store(Request $request)
  // {
  //   // Get data
  //   $email = $request->input('email');
  //   $productId = $request->input('product_id');

  //   // LOG IT
  //   Log::info('Notify request received', [
  //     'email' => $email,
  //     'product_id' => $productId
  //   ]);

  //   return response()->json([
  //     'status' => 'success',
  //     'message' => 'Email received successfully'
  //   ]);
  // }

  // public function store(Request $request)
  // {
  //   $request->validate([
  //     'email' => 'required|email',
  //     'product_id' => 'required'
  //   ]);
  //   $email = $request->input('email');
  //   $productId = $request->input('product_id');

  //   $exists = NotifySubscription::where('email', $email)
  //     ->where('product_id', $productId)
  //     ->exists();

  //   if ($exists) {
  //     return response()->json([
  //       'status' => 'exists',
  //       'message' => 'You are already subscribed'
  //     ]);
  //   }

  //   // ✅ Save to DB
  //   $subscription = NotifySubscription::create([
  //     'email' => $email,
  //     'product_id' => $productId
  //   ]);
  //   // 🚀 SEND EMAIL (test)
  //   Mail::to($email)->send(new BackInStockMail($productId));

  //   // LOG IT
  //   Log::info('Notify request received', [
  //     'email' => $email,
  //     'product_id' => $productId
  //   ]);
  //   return response()->json([
  //     'status' => 'success',
  //     'data' => $subscription
  //   ]);
  // }
  public function store(Request $request)
  {
    dd("test");
    $request->validate([
      'email' => 'required|email',
      'variant_id' => 'required'
    ]);
    $email = $request->input('email');
    $variantId = $request->input('variant_id'); // Note: Shopify sends variant_id, not product_id

    //dd($variantId);

    //  Call Shopify API
    $response = Http::withHeaders([
        'X-Shopify-Access-Token' => env('SHOPIFY_ACCESS_TOKEN')
    ])->get("https://your-store.myshopify.com/admin/api/2023-10/variants/$variantId.json");

    $variant = $response->json()['variant'];

    $inventoryItemId = $variant['inventory_item_id'];

    $exists = NotifySubscription::where('email', $email)
      ->where('product_id', $inventoryItemId) // Store inventory_item_id instead of product_id
      ->exists();

    if ($exists) {
      return response()->json([
        'status' => 'exists',
        'message' => 'You are already subscribed'
      ]);
    }

    // ✅ Save to DB
    $subscription = NotifySubscription::create([
      'email' => $email,
      'product_id' => $inventoryItemId
    ]);
    // 🚀 SEND EMAIL (test)
    //Mail::to($email)->send(new BackInStockMail($variantId));

    // LOG IT
    Log::info('Notify request received', [
      'email' => $email,
      'product_id' => $inventoryItemId
    ]);
    return response()->json([
      'status' => 'success',
      'data' => $subscription
    ]);
  }

  public function handleInventoryUpdate(Request $request)
  {
    $data = $request->all();

    \Log::info('Webhook received', $data);

    // Shopify sends inventory_item_id, not product_id
    $inventoryItemId = $data['inventory_item_id'] ?? null;
    $available = $data['available'] ?? 0;

    // Only act when stock is available
    if ($available > 0) {

      // ⚠️ You need to map inventory_item_id → product_id
      // For now assume they match (for testing)

      $subscriptions = NotifySubscription::where('product_id', $inventoryItemId)->get();

      foreach ($subscriptions as $sub) {
        Mail::to($sub->email)->send(new BackInStockMail($inventoryItemId));
      }

      \Log::info('Emails sent for product: ' . $inventoryItemId);
    }

    return response()->json(['status' => 'ok']);
  }
}
