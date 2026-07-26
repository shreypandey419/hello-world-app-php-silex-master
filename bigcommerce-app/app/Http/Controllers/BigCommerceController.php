<?php

namespace App\Http\Controllers;

use Bigcommerce\Api\Client as Bigcommerce;
use Firebase\JWT\JWT;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Redis;
use Illuminate\View\View;

class BigCommerceController extends Controller
{
    public function handleCallback(Request $request)
    {
        $payload = [
            'client_id' => config('services.bigcommerce.client_id'),
            'client_secret' => config('services.bigcommerce.client_secret'),
            'redirect_uri' => config('services.bigcommerce.redirect_uri'),
            'grant_type' => 'authorization_code',
            'code' => $request->input('code'),
            'scope' => $request->input('scope'),
            'context' => $request->input('context'),
        ];

        $response = Http::post(config('services.bigcommerce.auth_service') . '/oauth2/token', $payload);

        if ($response->successful()) {
            $data = $response->json();
            list($context, $storeHash) = explode('/', $data['context'], 2);
            $key = "kitty.php:{$storeHash}:{$data['user']['email']}";

            Redis::set($key, json_encode($data['user']));
            Redis::set("stores/{$storeHash}/auth", json_encode($data));

            return 'Hello ' . json_encode($data);
        } else {
            return 'Something went wrong... [' . $response->status() . '] ' . $response->body();
        }
    }

    public function handleLoad(Request $request)
    {
        $data = $this->verifySignedRequest($request->input('signed_payload'));
        if (empty($data)) {
            abort(401, 'Invalid signed_payload.');
        }

        session([
            'store_hash' => $data['store_hash'],
            'user' => $data['user'],
        ]);

        return view('app');
    }

    private function verifySignedRequest($signedRequest)
    {
        list($encodedData, $encodedSignature) = explode('.', $signedRequest, 2);

        // decode the data
        $signature = base64_decode($encodedSignature);
        $jsonStr = base64_decode($encodedData);
        $data = json_decode($jsonStr, true);

        // confirm the signature
        $expectedSignature = hash_hmac('sha256', $jsonStr, config('services.bigcommerce.client_secret'), $raw = false);
        if (!hash_equals($expectedSignature, $signature)) {
            error_log('Bad signed request from BigCommerce!');
            return null;
        }
        return $data;
    }

    public function handleRemoveUser(Request $request)
    {
        $data = $this->verifySignedRequest($request->input('signed_payload'));
        if (empty($data)) {
            return 'Invalid signed_payload.';
        }

        $key = "kitty.php:{$data['store_hash']}:{$data['user']['email']}";
        Redis::del($key);

        return '[Remove User] ' . $data['user']['email'];
    }

    public function handleStorefront($storeHash, $jwtToken)
    {
        $headers = ['Access-Control-Allow-Origin' => '*'];
        try {
            // First let's get the customer's ID from the token and confirm that they're who they say they are.
            $customerId = $this->getCustomerIdFromToken($jwtToken);

            // Next let's initialize the BigCommerce API for the store requested so we can pull data from it.
            $this->configureBCApi($storeHash);

            // Generate the recently purchased products HTML
            $recentlyPurchasedProductsHtml = $this->getRecentlyPurchasedProductsHtml($storeHash, $customerId);

            // Now respond with the generated HTML
            return response($recentlyPurchasedProductsHtml, 200, $headers);
        } catch (\Exception $e) {
            error_log("Error occurred while trying to get recently purchased items: {$e->getMessage()}");
            return response("", 500, $headers); // Empty string here to make sure we don't display any errors in the storefront.
        }
    }

    private function getCustomerIdFromToken($jwtToken)
    {
        $signedData = JWT::decode($jwtToken, config('services.bigcommerce.client_secret'), ['HS256', 'HS384', 'HS512', 'RS256']);
        return $signedData->customer->id;
    }

    private function configureBCApi($storeHash)
    {
        Bigcommerce::configure([
            'client_id' => config('services.bigcommerce.client_id'),
            'auth_token' => $this->getAuthToken($storeHash),
            'store_hash' => $storeHash
        ]);
    }

    private function getAuthToken($storeHash)
    {
        $authData = json_decode(Redis::get("stores/{$storeHash}/auth"));
        return $authData->access_token;
    }

    private function getRecentlyPurchasedProductsHtml($storeHash, $customerId)
    {
        $cacheKey = "stores/{$storeHash}/customers/{$customerId}/recently_purchased_products.html";
        $cacheLifetime = 60 * 5; // Set a 5 minute cache lifetime for this HTML block.

        // First let's see if we can find he HTML block in the cache so we don't have to reach out to BigCommerce's servers.
        $cachedContent = json_decode(Redis::get($cacheKey));
        if (!empty($cachedContent) && (int)$cachedContent->expiresAt > time()) { // Ensure the cache has not expired as well.
            return $cachedContent->content;
        }

        // Whelp looks like we couldn't find the HTML block in the cache, so we'll have to compile it ourselves.
        // First let's get all the customer's recently purchased products.
        $products = $this->getRecentlyPurchasedProducts($customerId);

        // Render the template with the recently purchased products fetched from the BigCommerce server.
        $htmlContent = view('recently_purchased', ['products' => $products])->render();
        $htmlContent = str_ireplace('http', 'https', $htmlContent); // Ensures we have HTTPS links, which for some reason we don't always get.

        // Save the HTML content in the cache so we don't have to reach out to BigCommece's server too often.
        Redis::set($cacheKey, json_encode(['content' => $htmlContent, 'expiresAt' => time() + $cacheLifetime]));

        return $htmlContent;
    }

    private function getRecentlyPurchasedProducts($customerId)
    {
        $products = [];

        foreach (Bigcommerce::getOrders(['customer_id' => $customerId]) as $order) {
            foreach (Bigcommerce::getOrderProducts($order->id) as $orderProduct) {
                $products[] = Bigcommerce::getProduct($orderProduct->product_id);
            }
        }

        return $products;
    }

    public function getProducts()
    {
        $storeHash = session('store_hash');
        if (empty($storeHash)) {
            abort(401, 'Unauthorized');
        }

        try {
            $this->configureBCApi($storeHash);
            $products = Bigcommerce::getProducts();
            return response()->json($products);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function getOrders()
    {
        $storeHash = session('store_hash');
        if (empty($storeHash)) {
            abort(401, 'Unauthorized');
        }

        try {
            $this->configureBCApi($storeHash);
            $orders = Bigcommerce::getOrders();
            return response()->json($orders);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }
}
