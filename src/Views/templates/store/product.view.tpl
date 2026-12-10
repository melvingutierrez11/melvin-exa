<section class="store-detail-wrap">
  <a class="store-back" href="index.php?page=Store_Catalog">← Volver a la tienda</a>
  {{if message}}<div class="store-message">{{message}}</div>{{endif message}}
  <article class="store-detail">
    <div class="store-detail-image"><img src="{{productImgUrl}}" alt="{{productName}}"></div>
    <div class="store-detail-info"><span class="store-kicker">MELVINSTORE / PRODUCTO</span><h1>{{productName}}</h1><div class="store-detail-price">L {{productPrice}}</div><div class="store-description">{{{productDescription}}}</div>
      <section class="store-specifications"><h2>Ficha técnica</h2>
        {{if productBrand}}<p><strong>Marca:</strong> {{productBrand}}</p>{{endif productBrand}}
        {{if productModel}}<p><strong>Modelo:</strong> {{productModel}}</p>{{endif productModel}}
        {{if productCategory}}<p><strong>Categoría:</strong> {{productCategory}}</p>{{endif productCategory}}
        {{if productWarranty}}<p><strong>Garantía:</strong> {{productWarranty}}</p>{{endif productWarranty}}
        {{if productSpecifications}}<p><strong>Especificaciones:</strong></p><div>{{{productSpecifications}}}</div>{{endif productSpecifications}}
      </section>
      <form method="post" action="index.php?page=Store_Product&productId={{productId}}" class="store-add-form">
        <input type="hidden" name="token" value="{{token}}">
        <label for="quantity">Cantidad</label><input id="quantity" name="quantity" type="number" min="1" max="99" value="1" required>
        <button type="submit" class="store-button">Agregar a la carretilla</button>
      </form>
    </div>
  </article>
</section>
