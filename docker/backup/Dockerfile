# Same major version as the db service, so pg_dump matches the server. The script is copied into the
# image because files bind-mounted from the repository do not survive Dokploy redeploys reliably.
FROM postgres:16-alpine

COPY --chmod=755 rawaa-backup.sh /usr/local/bin/rawaa-backup

ENTRYPOINT ["rawaa-backup"]
CMD ["loop"]
