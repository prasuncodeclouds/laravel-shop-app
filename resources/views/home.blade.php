<h1>Products</h1>

@foreach($products['products'] as $product)
    <p>{{ $product['title'] }}</p>
@endforeach