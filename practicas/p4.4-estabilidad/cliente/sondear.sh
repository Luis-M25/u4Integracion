#!/bin/sh
# Sonda del nodo cliente (práctica 4.4).
# Uso: sondear <ruta> [veces] [prefijo-id] [pausa-s]
#      sondear POST:/api/auth/login ...   (inicio de sesión con credenciales falsas)
# Envía cada petición con su propio X-Request-ID y muestra el código HTTP, el tiempo,
# la instancia que respondió (X-Backend-Instance) y el upstream de NGINX (X-Upstream).
ruta=$1; veces=${2:-1}; prefijo=${3:-sonda}; pausa=${4:-0}
metodo=GET; datos=
case "$ruta" in
  POST:*) metodo=POST; ruta=${ruta#POST:}; datos='{"username":"sonda","password":"clave-incorrecta"}' ;;
esac
etiqueta=$ruta; [ "$metodo" = POST ] && etiqueta="POST $ruta"

cab() { grep -i "^$1:" /tmp/cab | head -1 | cut -d' ' -f2- | tr -d '\r'; }

i=1
while [ "$i" -le "$veces" ]; do
  id=$(printf '%s-%02d' "$prefijo" "$i")
  r=$(curl -s -m 20 -o /tmp/cuerpo -D /tmp/cab -w '%{http_code} %{time_total}' -X "$metodo" \
      -H 'Accept: application/json' -H 'Content-Type: application/json' ${datos:+--data "$datos"} \
      -H "X-Request-ID: $id" "http://172.30.1.20$ruta")
  resumen=$(jq -rc 'if has("listo") then "listo=\(.listo)"
                    elif has("vivo") then "vivo=\(.vivo)"
                    elif has("estado") then "estado=\(.estado) bd=\(.servicios.base_datos.estado)"
                    else (.message // "") end' /tmp/cuerpo 2>/dev/null | cut -c1-48)
  reintento=$(cab retry-after)
  printf '%-20s %-20s HTTP %s %6ss  instancia=%-9s upstream=%-18s %s%s\n' \
    "$id" "$etiqueta" "${r% *}" "${r#* }" "$(cab x-backend-instance)" "$(cab x-upstream)" \
    "$resumen" "${reintento:+  [Retry-After: $reintento]}"
  i=$((i + 1))
  if [ "$pausa" != 0 ]; then sleep "$pausa"; fi
done
