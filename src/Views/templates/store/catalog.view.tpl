<section class="store-wrap">
  <div class="store-heading"><span>TECNOLOGÍA PARA TU DÍA A DÍA</span><h1>Explora nuestros productos</h1><p>Encuentra tus productos favoritos en MelvinStore.</p></div>
  {{if hasProducts}}
  <div class="store-grid">
    {{foreach products}}
    <article class="store-card">
      <a class="store-card-image" href="index.php?page=Store_Product&productId={{productId}}"><img src="{{productImgUrl}}" alt="{{productName}}" loading="lazy"></a>
      <div class="store-card-body"><h2>{{productName}}</h2><p>{{productDescription}}</p><strong>L {{productPrice}}</strong><a class="store-button" href="index.php?page=Store_Product&productId={{productId}}">Ver producto</a></div>
    </article>
    {{endfor products}}
  </div>
  {{endif hasProducts}}
  {{ifnot hasProducts}}<div class="store-empty">Todavía no hay productos disponibles.</div>{{endifnot hasProducts}}
</section>
