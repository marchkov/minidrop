param(
    [int]$Port = 8000
)

php `
    -d upload_max_filesize=0 `
    -d post_max_size=0 `
    -d max_file_uploads=50 `
    -d memory_limit=1024M `
    -S "127.0.0.1:$Port" `
    -t .
