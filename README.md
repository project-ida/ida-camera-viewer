# IDA Camera Viewer

Browse timestamped experiment photos, scrub through them on a slider, or play them as a timelapse. [`index.html`](index.html) provides the viewer, and [`images.php`](images.php) lists the available frames. The browser loads each image directly from the web server.

## Set up the viewer

On a PHP-enabled web server, clone this repository into `cameras-viewer` alongside `cameras-data` under the web root. Run `git clone REPO_URL cameras-viewer` from the web root, using the repository's clone URL in place of `REPO_URL`.

```text
web-root/
├── cameras-viewer/
│   ├── index.html
│   └── images.php
└── cameras-data/
    └── picamera1/
        └── 720/
            └── img_20260101_120000.jpg
```

Open `/cameras-viewer/index.html`. PHP needs read access to the image folder, and the web server needs to serve those same files under `/cameras-data/picamera1/720/`. If you change the data folder, update `$IMAGE_FOLDER` in [`images.php`](images.php). That setting determines both the path PHP scans and the public URL prefix.

Place JPEG or PNG files directly in the image folder. PHP reads capture times from names like `img_20260101_120000.jpg` and uses the file's modification time when the name has no timestamp.

### Block web access to `.git` on Apache

For a checkout under the web root, add this rule to the parent `.htaccess` immediately after `RewriteEngine On` and before any redirects. If `cameras-viewer` defines its own rewrite rules, add it there too.

```apache
RewriteRule (^|/)\.git(/|$) - [F,NC]
```

Check that a request to `/cameras-viewer/.git/HEAD` returns HTTP `403`.

## Use the viewer

- **Folder range** shows the earliest and latest frames in the entire folder. Use **Refresh** to pick up newly captured images.
- Set **Selected start** and **Selected end**, then click **Apply**. Leave the end blank to include the latest available frame.
- **Granularity** controls sampling. `1` includes every frame in the selected range, and `10` keeps every tenth frame starting with the first.
- Drag the slider to inspect a frame, or use **Play**, **Pause**, and **FPS** to control playback.

If the viewer shows no frames and [`images.php`](images.php) returns HTTP `500`, check the PHP error log for the directory it could not read.
