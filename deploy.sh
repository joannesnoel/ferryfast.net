#!/usr/bin/env bash
# Build, push and roll out Ferry Fast to the k3s cluster (namespace: ferryfast).
#
#   ./deploy.sh            # tag = timestamp-gitsha
#   ./deploy.sh mytag      # explicit tag
#
# Images are pushed to the local registry (localhost:5000 on this machine),
# which the cluster nodes pull as registry.lan:5000.
set -euo pipefail
cd "$(dirname "$0")"

NS=ferryfast
PUSH_REG=localhost:5000
TAG=${1:-$(date +%Y%m%d%H%M%S)-$(git rev-parse --short HEAD)}
BACKEND=ferryfast-backend
FRONTEND=ferryfast-frontend

if ! kubectl -n "$NS" get secret app-secrets >/dev/null 2>&1; then
  echo "secret app-secrets missing in namespace $NS; see k8s/11-secret.example.yaml" >&2
  exit 1
fi

docker build -t "$PUSH_REG/$BACKEND:$TAG"  backend/
docker build -t "$PUSH_REG/$FRONTEND:$TAG" frontend/
docker push "$PUSH_REG/$BACKEND:$TAG"
docker push "$PUSH_REG/$FRONTEND:$TAG"

kubectl apply -f k8s/00-namespace.yaml
kubectl apply -f k8s/05-garage-web-service.yaml -f k8s/10-configmap.yaml -f k8s/20-postgres.yaml -f k8s/21-redis.yaml
kubectl -n "$NS" rollout status deploy/postgres --timeout=300s
kubectl -n "$NS" rollout status deploy/redis --timeout=120s

kubectl -n "$NS" delete job migrate --ignore-not-found
sed "s/__TAG__/$TAG/g" k8s/50-migrate-job.yaml | kubectl apply -f -
kubectl -n "$NS" wait --for=condition=complete job/migrate --timeout=300s || {
  kubectl -n "$NS" logs job/migrate; exit 1; }
kubectl -n "$NS" logs job/migrate

for f in k8s/30-web.yaml k8s/31-queue.yaml k8s/32-scheduler.yaml k8s/35-frontend.yaml; do
  sed "s/__TAG__/$TAG/g" "$f" | kubectl apply -f -
done
kubectl apply -f k8s/40-ingress.yaml

for d in web queue scheduler frontend; do
  kubectl -n "$NS" rollout status deploy/$d --timeout=300s
done
echo "deployed $BACKEND:$TAG + $FRONTEND:$TAG -> https://ferryfast.net"
