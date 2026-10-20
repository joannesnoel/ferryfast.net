# syntax=docker/dockerfile:1.6
# Production image: Quasar SPA built once, served as static files by nginx.
# Build context: frontend/

FROM node:20-alpine AS build
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci --legacy-peer-deps --no-audit --no-fund
COPY . .
# Same-origin API; the ingress routes /api to the backend.
ARG VITE_API_URL=/api/v1
ENV VITE_API_URL=$VITE_API_URL
RUN printf 'VITE_API_URL=%s\nVITE_APP_NAME="Ferry Fast"\n' "$VITE_API_URL" > .env \
    && npx quasar build

FROM nginx:1.27-alpine AS runtime
COPY docker/nginx.conf /etc/nginx/conf.d/default.conf
COPY --from=build /app/dist/spa /usr/share/nginx/html
EXPOSE 80
