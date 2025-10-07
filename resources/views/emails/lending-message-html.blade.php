<!DOCTYPE html>
<html>
    <head>
        <meta charset="UTF-8">
        <style>
            body {
                font-family: system-ui, sans-serif;
                background-color: #ffffff;
                color: #27272a;
            }

            .container {
                margin: 0 auto;
                padding: 1rem;
                max-width: 600px;
            }

            .btn {
                background-color: #006688;
                color: #ffffff;
                padding: .75rem 1rem;
                border-radius: .375rem;
                text-decoration: none;
            }

            .btn:hover {
                background-color: #005678;
            }

            .text-center {
                text-align: center;
            }
        </style>
    </head>

    <body>
        <div class="container">
            <h1 class="text-center">GISELA</h1>
            <p class="text-center">Eine neue Nachricht zur Ausleihe {{ $projectName }} ist eingetroffen.</p>
            <p class="text-center">A new message about the lending {{ $projectName }} has arrived.</p>
            <br />
            <p class="text-center"><a class="btn" href="{{ $link }}">Ansehen | View</a></p>
        </div>
    </body>
</html>