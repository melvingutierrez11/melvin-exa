<section class="store-cart-wrap">
  <div class="store-heading"><span>MELVINSTORE</span><h1>Mi carretilla</h1><p>Revisa los productos que seleccionaste.</p></div>
  {{if added}}<div class="store-success">Producto agregado a la carretilla.</div>{{endif added}}
  {{if error}}<div class="store-message">No se pudo validar la solicitud. Actualiza la página e inténtalo nuevamente.</div>{{endif error}}
  {{if hasItems}}
  <div class="store-cart-list">
    {{foreach items}}
    <article class="store-cart-item">
      <img src="{{productImgUrl}}" alt="{{productName}}">
      <div class="store-cart-product"><h2>{{productName}}</h2><span>L {{productPrice}}</span></div>
      <form method="post" action="index.php?page=Cart_Cart" class="store-cart-quantity"><input type="hidden" name="token" value="{{token}}"><input type="hidden" name="productId" value="{{productId}}"><input type="hidden" name="action" value="update"><label for="qty-{{productId}}">Cantidad</label><input id="qty-{{productId}}" type="number" name="quantity" min="1" max="99" value="{{quantity}}"><button type="submit">Actualizar</button></form>
      <strong class="store-cart-subtotal">L {{subtotal}}</strong>
      <form method="post" action="index.php?page=Cart_Cart"><input type="hidden" name="token" value="{{token}}"><input type="hidden" name="productId" value="{{productId}}"><input type="hidden" name="action" value="remove"><button class="store-remove" type="submit">Eliminar</button></form>
    </article>
    {{endfor items}}
  </div>
  <div class="store-cart-total"><span>Total</span><strong>L {{total}}</strong></div>
  <div class="store-cart-actions"><a class="store-button store-button-light" href="index.php?page=Store_Catalog">Seguir comprando</a><a class="store-button" href="index.php?page=Checkout_Checkout">Continuar al pago</a></div>
  {{endif hasItems}}
  {{ifnot hasItems}}<div class="store-empty"><p>Tu carretilla está vacía.</p><a class="store-button" href="index.php?page=Store_Catalog">Explorar productos</a></div>{{endifnot hasItems}}
</section>
