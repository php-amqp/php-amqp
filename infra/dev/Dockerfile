# syntax=docker/dockerfile:1.28.0@sha256:bb22d9815c728170f72750f4e5b0d672e06176142e1d602c7e66c050100b7e5b
FROM base AS common
RUN echo 'PATH=$PATH:/src/infra/tools' | tee -a /etc/bashrc /etc/bash.bashrc
COPY --from=composer:2.11.2@sha256:cd3a90dc5624c59a2f9ddf80dad08569f06416db31de519024f249d63bca554b /usr/bin/composer /usr/local/bin/composer
CMD PHP_AMQP_DOCKER_ENTRYPOINT=1 php /src/infra/tools/pamqp-docker-setup && sleep infinity

FROM common AS redhatish
RUN dnf install -y 'dnf-command(config-manager)'
RUN dnf config-manager --set-enabled crb
RUN dnf install -y gcc clang libtool pkg-config autoconf gdb valgrind git unzip librabbitmq-devel
RUN dnf install -y https://rpms.remirepo.net/enterprise/remi-release-9.rpm
ARG php_version
RUN dnf module install -y php:remi-${php_version}
RUN dnf install -y php-devel

# Install packages on Debian flavored distributions
FROM common AS debianish
ENV DEBIAN_FRONTEND=noninteractive
RUN apt-get update -yqq
RUN apt-get install -yqq curl
RUN . /etc/os-release && \
    curl https://apt.llvm.org/llvm-snapshot.gpg.key > /etc/apt/trusted.gpg.d/llvm-snapshot.asc  && \
    echo "deb https://apt.llvm.org/$VERSION_CODENAME llvm-toolchain-$VERSION_CODENAME-23 main" > /etc/apt/sources.list.d/llvm.list
RUN apt-get update -yqq
RUN apt-get install -yqq gcc clang libtool pkg-config autoconf gdb valgrind librabbitmq-dev git unzip
RUN apt-get install -yqq clang-format-23

# Install PHP on Ubuntu
FROM debianish AS ubuntu-php
RUN apt-get install -yqq software-properties-common
RUN add-apt-repository ppa:ondrej/php
RUN sed -e "s:main:main main/debug:" -i /etc/apt/sources.list.d/ondrej-*.list
RUN apt-get update -yqq
ARG php_version
RUN apt-get install -yqq php${php_version}-dev php${php_version}-common-dbgsym php${php_version}-cli-dbgsym

FROM debianish AS debian-php
# Rebuild to enable debug build
RUN apt-get install -y --no-install-recommends \
      libargon2-dev \
      libcurl4-openssl-dev \
      libonig-dev \
      libreadline-dev \
      libsodium-dev \
      libsqlite3-dev \
      libssl-dev \
      libxml2-dev \
      zlib1g-dev \
    && \
    docker-php-source extract && \
    cd /usr/src/php && \
    sh -c 'eval $(php --info | grep "^Configure Command" | cut -d " " -f 5-) --enable-debug' && \
    make -j $(nproc) && \
    make install \
