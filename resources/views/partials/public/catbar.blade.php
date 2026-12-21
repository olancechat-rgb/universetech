<nav class="catbar" aria-label="Product categories">
  <div class="container catbar-inner">
    <ul class="catbar-list">
      @foreach (($navCategories ?? []) as $category)
        <li><a href="{{ url('category/'.$category['slug']) }}">{{ $category['name'] }}</a></li>
      @endforeach
    </ul>
  </div>
</nav>
