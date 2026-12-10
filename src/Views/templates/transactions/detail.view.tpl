<section class="store-cart-wrap">
  <div class="store-heading"><span>MELVINSTORE / TRANSACCIÓN</span><h1>Detalle del pedido</h1><p>Consulta los productos y la información de tu pedido.</p></div>
  <div class="store-payment-panel">
    <div class="store-payment-data"><span>Referencia</span><strong>{{transactionReference}}</strong><span>Fecha</span><strong>{{transactionDate}}</strong><span>Correo</span><strong>{{customerEmail}}</strong><span>Método de pago</span><strong>{{paymentMethod}}</strong><span>Estado</span><strong class="{{statusClass}}">{{statusLabel}}</strong></div>
  </div>
  <div class="store-cart-list">
    {{foreach items}}
    <article class="store-cart-item">
      <div class="store-cart-product"><h2>{{productName}}</h2><span>L {{unitPrice}} × {{quantity}}</span></div>
      <strong class="store-cart-subtotal">L {{subtotal}}</strong>
    </article>
    {{endfor items}}
  </div>
  <div class="store-cart-total"><span>Total de la transacción</span><strong>L {{total}}</strong></div>
  <div class="store-cart-actions"><a class="store-button" href="index.php?page=Transactions_History">Volver a mis pedidos</a><a class="store-button store-button-light" href="index.php?page=Store_Catalog">Continuar comprando</a></div>
</section>
