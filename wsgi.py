from app import app

# WSGI Entry Point for Production Cloud Deployment (PythonAnywhere, Gunicorn, Waitress, Render)
if __name__ == "__main__":
    app.run()
