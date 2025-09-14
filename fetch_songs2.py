import sys
import subprocess
import os

# Arguments from PHP
song_name = sys.argv[1]

# Output folder
output_folder = "songs"

# Run spotDL to download
subprocess.run([
    "spotdl",
    song_name,
    "--output", os.path.join(output_folder, "{artist}/{title}.{ext}")
])
