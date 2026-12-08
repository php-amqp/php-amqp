FROM alpine:3.24.0@sha256:a2d49ea686c2adfe3c992e47dc3b5e7fa6e6b5055609400dc2acaeb241c829f4
RUN apk add openssl
RUN apk add acl
CMD /src/infra/tools/pamqp-certificates-generate /src/infra/tls/certificates
