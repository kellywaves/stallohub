<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
@foreach ($pages as $page)
  <url>
    <loc>{{ route($page) }}</loc>
  </url>
@endforeach
@foreach ($stores as $store)
  <url>
    <loc>{{ route('storefront.show', $store->slug) }}</loc>
    <lastmod>{{ $store->updated_at?->toAtomString() }}</lastmod>
  </url>
@endforeach
</urlset>
