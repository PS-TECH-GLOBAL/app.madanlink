    
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice Management System</title>
    <link rel="shortcut icon" href="assets/img/favicon.png" />
    <link rel="apple-touch-icon" href="assets/img/favicon.png"/>
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css" rel="stylesheet">

    <link href="src/plugins/alertify/alertify.rtl.min.css" rel="stylesheet">
    <link href="src/plugins/alertify/alertify-default-theme.rtl.min.css" rel="stylesheet">
    <link href="src/plugins/dropify/dropify.min.css" rel="stylesheet">
    <link href="src/plugins/datatable/datatables.min.css" rel="stylesheet">
    <link href="src/plugins/hoverme/hoverMe.css" rel="stylesheet">
    <link href="src/plugins/modal/tailwind-jquery-modal.css" rel="stylesheet">
    <link href="src/plugins/taginput/tailwindcss-tag-input.css" rel="stylesheet">
    <link href="src/plugins/ps-switch.css" rel="stylesheet">

    <link href="src/output.css?v=<?= @filemtime(__DIR__ . '/../src/output.css') ?: 1; ?>" rel="stylesheet">
    <link href="src/custom.css?v=<?= @filemtime(__DIR__ . '/../src/custom.css') ?: 1; ?>" rel="stylesheet">
    <style>
        .password-toggle-wrapper {
            position: relative;
        }

        .password-toggle-field {
            padding-right: 3rem !important;
        }

        .password-toggle-btn {
            position: absolute;
            right: 0.9rem;
            top: 50%;
            transform: translateY(-50%);
            border: 0;
            background: transparent;
            color: #9ca3af;
            cursor: pointer;
            padding: 0.25rem;
            line-height: 1;
            transition: color 0.2s ease;
        }

        .password-toggle-btn:hover {
            color: #ffffff;
        }

        input[type="date"],
        input[type="datetime-local"],
        input[type="time"],
        input[type="month"],
        input[type="week"] {
            color-scheme: light;
        }

        input[type="date"]::-webkit-calendar-picker-indicator,
        input[type="datetime-local"]::-webkit-calendar-picker-indicator,
        input[type="time"]::-webkit-calendar-picker-indicator,
        input[type="month"]::-webkit-calendar-picker-indicator,
        input[type="week"]::-webkit-calendar-picker-indicator {
            filter: invert(1);
            opacity: 0.95;
            cursor: pointer;
        }

        /* Custom 5px dark scrollbar */
        ::-webkit-scrollbar {
            width: 5px;
            height: 5px;
        }

        ::-webkit-scrollbar-track {
            background: #0f172a;
        }

        ::-webkit-scrollbar-thumb {
            background: #475569;
            border-radius: 9999px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: #64748b;
        }

        ::-webkit-scrollbar-corner {
            background: #0f172a;
        }

        @supports not selector(::-webkit-scrollbar) {
            * {
                scrollbar-width: thin;
                scrollbar-color: #475569 #0f172a;
            }
        }
    </style>
