<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use App\Models\Shop;

class ShopifyController extends Controller
{
  public function install(Request $request)
  {
    $shop = $request->get('shop');

    $scopes = env('SHOPIFY_SCOPES');
    $redirectUri = env('SHOPIFY_APP_URL') . '/auth/callback';

    $url = "https://{$shop}/admin/oauth/authorize?" . http_build_query([
      'client_id' => env('SHOPIFY_API_KEY'),
      'scope' => $scopes,
      'redirect_uri' => $redirectUri,
    ]);
    //dd($url);
    return redirect($url);
  }
  public function callback(Request $request)
  {
    $shop = $request->get('shop');
    $code = $request->get('code');
    //dd($shop, $code);
    $response = Http::post("https://{$shop}/admin/oauth/access_token", [
      'client_id' => env('SHOPIFY_API_KEY'),
      'client_secret' => env('SHOPIFY_API_SECRET'),
      'code' => $code,
    ]);

    $accessToken = $response['access_token'];

    // Store in DB
    // Shop::updateOrCreate(...)

    session([
      'shop' => $shop,
      'access_token' => $accessToken
    ]);

    return redirect('/home');
  }
  // public function home()
  // {
  //   return "Shopify app installed successfully!";
  // }
  public function home()
  {
    $shop = session('shop');
    //dd($shop);
    $accessToken = session('access_token');
    //dd($accessToken);
    $response = Http::withHeaders([
      'X-Shopify-Access-Token' => $accessToken
    ])->get("https://{$shop}/admin/api/2024-01/products.json");
    
    //dd($response->json());
    $products = $response->json();

    return view('home', compact('products'));
  }
}
