@extends('layouts.app')

@section('content')
<div class="container mx-auto py-8">
  @if(session('status'))
    <div class="bg-green-100 p-3 rounded mb-4">{{ session('status') }}</div>
  @endif

  <form method="POST" action="{{ route('products.sync') }}" class="mb-4">
    @csrf
    <button class="px-4 py-2 bg-indigo-600 text-white rounded">Sync Products</button>
  </form>

  <table class="min-w-full border">
    <thead>
      <tr class="bg-gray-50 text-left">
        <th class="p-2 border">Shopify ID</th>
        <th class="p-2 border">Title</th>
        <th class="p-2 border">Handle</th>
        <th class="p-2 border">Vendor</th>
        <th class="p-2 border">Status</th>
      </tr>
    </thead>
    <tbody>
    @foreach($products as $p)
      <tr>
        <td class="p-2 border">{{ $p->shopify_id }}</td>
        <td class="p-2 border">{{ $p->title }}</td>
        <td class="p-2 border">{{ $p->handle }}</td>
        <td class="p-2 border">{{ $p->vendor }}</td>
        <td class="p-2 border">{{ $p->status }}</td>
      </tr>
    @endforeach
    </tbody>
  </table>

  <div class="mt-4">{{ $products->links() }}</div>
</div>
@endsection
