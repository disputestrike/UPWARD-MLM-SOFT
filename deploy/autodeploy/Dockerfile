# Railway cron service "autodeploy": deploys main to the web service when main moves (see autodeploy.py).
FROM python:3.12-alpine
COPY autodeploy.py /app/autodeploy.py
USER nobody
CMD ["python", "-I", "/app/autodeploy.py"]
