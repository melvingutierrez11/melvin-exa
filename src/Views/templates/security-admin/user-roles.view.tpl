<section class="security-wrap">
  <div class="security-heading"><div><p class="security-eyebrow">Administración de seguridad</p><h1>Roles por usuario</h1><p>Asigne roles a los usuarios del sistema o inactive una asignación existente.</p></div></div>
  {{if hasError}}<div class="security-alert">{{error}}</div>{{endif hasError}}
  {{if saved}}<div class="security-success">La operación se realizó correctamente.</div>{{endif saved}}
  {{if hasUsers}}
  <div class="security-panel">
    <h2>1. Seleccionar usuario</h2>
    <form method="get" action="index.php" class="security-inline-form">
      <input type="hidden" name="page" value="Security_UserRoles">
      <label for="userCod">Usuario del sistema</label>
      <select id="userCod" name="userCod" onchange="this.form.submit()">
        {{foreach users}}<option value="{{usercod}}" {{selected}}>{{userLabel}}</option>{{endfor users}}
      </select>
      <button type="submit" class="security-button">Consultar</button>
    </form>
  </div>
  {{if hasUser}}
  <div class="security-panel">
    <h2>2. Asignar un rol</h2>
    {{if hasAvailableRoles}}
    <form method="post" action="index.php?page=Security_UserRoles" class="security-inline-form">
      <input type="hidden" name="token" value="{{token}}"><input type="hidden" name="userCod" value="{{userCod}}"><input type="hidden" name="action" value="assign">
      <label for="rolescod">Rol disponible</label>
      <select id="rolescod" name="rolescod" required>{{foreach availableRoles}}<option value="{{rolescod}}">{{rolesdsc}} ({{rolescod}})</option>{{endfor availableRoles}}</select>
      <button type="submit" class="security-button">Asignar rol</button>
    </form>
    {{endif hasAvailableRoles}}
    {{ifnot hasAvailableRoles}}<p class="security-muted">No hay más roles activos disponibles para asignar a este usuario.</p>{{endifnot hasAvailableRoles}}
  </div>
  <div class="security-panel">
    <h2>3. Roles asignados</h2>
    <div class="security-table-wrap"><table class="security-table"><thead><tr><th>Código</th><th>Descripción</th><th>Estado de asignación</th><th>Acción</th></tr></thead><tbody>
      {{foreach assignments}}
      <tr><td>{{rolescod}}</td><td>{{rolesdsc}}</td><td><span class="{{statusClass}}">{{statusText}}</span></td><td><form method="post" action="index.php?page=Security_UserRoles" class="security-action-form"><input type="hidden" name="token" value="{{~token}}"><input type="hidden" name="userCod" value="{{~userCod}}"><input type="hidden" name="rolescod" value="{{rolescod}}"><input type="hidden" name="action" value="status"><input type="hidden" name="newStatus" value="{{newStatus}}"><button class="security-button {{statusClass}}-button" type="submit">{{actionLabel}}</button></form></td></tr>
      {{endfor assignments}}
    </tbody></table></div>
    {{ifnot hasAssignments}}<p class="security-muted">Este usuario todavía no tiene roles asignados.</p>{{endifnot hasAssignments}}
  </div>
  {{endif hasUser}}
  {{endif hasUsers}}
  {{ifnot hasUsers}}<div class="security-panel"><p class="security-muted">No hay usuarios registrados en la tabla usuario.</p></div>{{endifnot hasUsers}}
</section>
