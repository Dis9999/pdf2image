# PDF to Image-based PDF Converter (Docker)

This project converts PDF files into **image-based PDFs** to prevent text copying.
Optionally, it can apply a **text watermark** to each page.
The tool is designed as a **CLI utility**, intended to be run locally via Docker.

## Features

- Converts PDF pages into images and rebuilds them into a PDF
- Prevents text selection and copying
- Optional diagonal text watermark
- Adjustable DPI and JPEG quality
- Batch processing (all PDFs in `input/` directory)
- Works identically on any OS via Docker

## Project Structure

```
pdf2image-docker/
├─ Dockerfile
├─ docker-compose.yml
├─ convert.php
├─ fonts/
│  └─ DejaVuSans.ttf
├─ input/      # Place source PDF files here
└─ output/     # Converted PDFs will appear here
```

## Requirements

- Docker 20+
- Docker Compose v2 (`docker compose`)

No PHP, Imagick, or Ghostscript installation is required on the host machine.

## Build the Docker Image

From the project root directory:

```bash
docker build -t pdf2image:latest .
```

Or using Docker Compose:

```bash
docker compose build  # builds image as pdf2image:latest
```

## Running with `docker run`

1. Place PDF files into the `input/` directory
2. Run the container:

```bash
docker run --rm \
  -v "$(pwd)/input:/app/input" \
  -v "$(pwd)/output:/app/output" \
  pdf2image:latest \"
  --dpi=150 \
  --quality=75 \
  --watermark="CONFIDENTIAL" \
  --fontsize=72
```

### Parameters

| Option        | Description                         | Default |
| ------------- | ----------------------------------- | ------- |
| `--dpi`       | Rendering DPI (100–150 recommended) | `150`   |
| `--quality`   | JPEG quality (60–85 recommended)    | `75`    |
| `--watermark` | Watermark text (optional)           | none    |
| `--fontsize`  | Watermark font size (optional)      | `72`    |

_Note: font size can be from 12 to 300._

### Without watermark

```bash
docker run --rm \
  -v "$(pwd)/input:/app/input" \
  -v "$(pwd)/output:/app/output" \
  pdf2image:latest --dpi=120 --quality=70
```

## Running with `docker compose`

### Option 1: Using predefined command

Edit `docker-compose.yml`:

```yaml
services:
  pdf2image:
    build: .
    volumes:
      - ./input:/app/input
      - ./output:/app/output
      - ./convert.php:/app/convert.php:ro
    command:
      - --dpi=150
      - --quality=75
      - --watermark=CONFIDENTIAL
      - --fontsize=72
```

Run:

```bash
docker compose run --rm pdf2image  # uses image pdf2image:latest
```

### Option 2: Override parameters at runtime

```bash
docker compose run --rm pdf2image  # uses image pdf2image:latest \
  --dpi=120 \
  --quality=70 \
  --watermark="Internal Use Only"
```

## Typical Workflow

1. Add new PDF files to `input/`
2. Run the container (`docker run` or `docker compose run`)
3. Retrieve processed PDFs from `output/`

The container exits automatically after processing all files.

## Cleanup

Remove built images (optional):

```bash
docker compose down --rmi local
```

## Diagnostics

Check Imagick inside the container:

```bash
docker run --rm pdf2image php -m | grep imagick
```

Check Ghostscript version:

```bash
docker run --rm pdf2image gs --version
```

## Notes

- This is a **CLI batch tool**, not a long-running service
- Always use `docker compose run`, not `docker compose up`
- Large PDFs may require more memory (`--memory=2g`)

## License

MIT

If you need enhancements (environment variables, logging, skipping already processed files, etc.), feel free to extend the script.
