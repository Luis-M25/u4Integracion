# Nodo cliente de la práctica 4.4: curl, jq y la sonda que registra instancia e id.
FROM alpine:3.20
RUN apk add --no-cache curl jq
COPY sondear.sh /usr/local/bin/sondear
RUN chmod +x /usr/local/bin/sondear
