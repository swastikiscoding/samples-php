FROM php:8.2-cli

# Install system dependencies and MongoDB extension
RUN apt-get update && apt-get install -y \
    git \
    curl \
    unzip \
    libssl-dev \
    pkg-config \
    && pecl install mongodb \
    && docker-php-ext-enable mongodb \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

# Install Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# Set working directory
WORKDIR /app

# Copy composer files first for better caching
COPY composer.json ./

# Install dependencies
RUN composer install --no-dev --optimize-autoloader --no-scripts

# Copy application code
COPY . .

# Expose port
EXPOSE 8080

# Start the application
CMD ["php", "-S", "0.0.0.0:8080", "-t", "public"]
