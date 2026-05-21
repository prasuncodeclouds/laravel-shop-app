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

  // Note: Shopify sends variant_id, not product_id. We will need to fetch inventory_item_id using Shopify API and store that instead for accurate matching in webhook.
  public function store(Request $request)
  {
    //dd("test");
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
    ])->get("https://test-laravel-shoopify-store.myshopify.com/admin/api/2023-10/variants/$variantId.json");

    //dd($response->json());
    // DEBUG
    \Log::info('Shopify response', $response->json());
    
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
  // Note: Shopify sends variant_id, not product_id. We will need to fetch inventory_item_id using Shopify API and store that instead for accurate matching in webhook.

  // public function store(Request $request)
  // {
  //   //\Log::info('Request working', $request->all());
  //   // Get values
  //   $email = $request->input('email');
  //   $variantId = $request->input('variant_id');

  //   $response = Http::withHeaders([
  //     'X-Shopify-Access-Token' => env('SHOPIFY_ACCESS_TOKEN')
  //   ])->get("https://test-laravel-shoopify-store.myshopify.com/admin/api/2023-10/variants/$variantId.json");

  //   $data = $response->json();

  //   // DEBUG
  //   \Log::info('Shopify response', $data);

  //   // Debug
  //   // \Log::info('Email: ' . $email);
  //   // \Log::info('Variant ID: ' . $variantId);

  //   // return response()->json([
  //   //   'email' => $email,
  //   //   'variant_id' => $variantId
  //   // ]);
  // }
  public function handleInventoryUpdate(Request $request)
  {
    $data = $request->all();

    \Log::info('Webhook received', $data);

    // Shopify sends inventory_item_id, not product_id
    $inventoryItemId = $data['inventory_item_id'] ?? null;
    $available = $data['available'] ?? 0;

    // Only act when stock is available
    if ($available > 0) {

      // You need to map inventory_item_id → product_id
      // For now assume they match (for testing)

      //$subscriptions = NotifySubscription::where('product_id', $inventoryItemId)->get();
      $subscriptions = NotifySubscription::where('product_id', $inventoryItemId)->where('notified', 0)->get();

      foreach ($subscriptions as $sub) {
        Mail::to($sub->email)->send(new BackInStockMail($inventoryItemId));
        $sub->update(['notified' => 1]); // Mark as notified
      }

      \Log::info('Emails sent for product: ' . $inventoryItemId);
    }

    return response()->json(['status' => 'ok']);
  }
}
