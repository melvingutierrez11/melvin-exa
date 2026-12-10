<section class="store-cart-wrap">
  <div class="store-heading"><span>MELVINSTORE / PAGO</span><h1>Confirmar compra</h1><p>Revisa tu pedido antes de procesar el pago de prueba.</p></div>
  {{if error}}<div class="store-message">{{error}}</div>{{endif error}}
  {{if hasItems}}
  <div class="store-cart-list">
    {{foreach items}}
    <article class="store-cart-item">
      <img src="{{productImgUrl}}" alt="{{productName}}">
      <div class="store-cart-product"><h2>{{productName}}</h2><span>L {{unitPrice}}</span></div>
      <div class="store-cart-product"><span>Cantidad: {{quantity}}</span></div>
      <strong class="store-cart-subtotal">L {{subtotal}}</strong>
    </article>
    {{endfor items}}
  </div>
  <div class="store-cart-total"><span>Total a pagar</span><strong>L {{total}}</strong></div>
  <div class="store-payment-panel">
    <h2>Pasarela de pago simulada</h2>
    <p>Esta pantalla es un entorno de demostración. No se realizará ningún cobro real ni debes ingresar datos de una tarjeta bancaria.</p>
    <div class="store-payment-data"><span>Correo del cliente</span><strong>{{email}}</strong><span>Método</span><strong>Pago de prueba MelvinStore</strong></div>
    <form method="post" action="index.php?page=Checkout_Checkout" class="store-payment-actions">
      <input type="hidden" name="token" value="{{token}}">
      <button type="submit" name="outcome" value="APPROVED" class="store-button">Simular pago aprobado</button>
      <button type="submit" name="outcome" value="DECLINED" class="store-button store-button-light">Simular pago rechazado</button>
    </form>
  </div>
  <div class="store-cart-actions"><a class="store-button store-button-light" href="index.php?page=Cart_Cart">Volver a la carretilla</a></div>
  {{endif hasItems}}
  {{ifnot hasItems}}<div class="store-empty"><p>No hay productos disponibles para pagar.</p><a class="store-button" href="index.php?page=Store_Catalog">Explorar productos</a></div>{{endifnot hasItems}}
</section>
