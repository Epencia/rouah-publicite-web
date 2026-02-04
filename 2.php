<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>NATIONAL SECURITY SYSTEM</title>
<meta name="viewport" content="width=device-width, initial-scale=1">

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">

<style>
body {
    background: radial-gradient(circle at top, #0b1a2a, #02070d);
    color: #7fd3ff;
    font-family: Consolas, "Courier New", monospace;
    height: 100vh;
    overflow: hidden;
}


@keyframes scan {
    0% { top: -5px; }
    100% { top: 100%; }
}

/* Login container */
.login-box {
    background: rgba(5, 15, 30, 0.95);
    border: 1px solid rgba(127,211,255,0.3);
    padding: 32px;
    border-radius: 6px;
}

/* Inputs */
.form-control {
    background: transparent;
    border: 1px solid rgba(127,211,255,0.4);
    color: #7fd3ff;
}

.form-control:focus {
    box-shadow: none;
    border-color: #7fd3ff;
}

/* Button */
.btn-secure {
    background: rgba(127,211,255,0.9);
    color: #02070d;
    font-weight: 600;
    letter-spacing: 1px;
}

.btn-secure:hover {
    background: #7fd3ff;
}

/* Terminal */
.terminal {
    font-size: 12px;
    background: #02070d;
    border: 1px solid rgba(127,211,255,0.3);
    padding: 10px;
    height: 120px;
    overflow-y: auto;
    margin-top: 15px;
}

/* Legal text */
.legal {
    font-size: 10px;
    color: rgba(127,211,255,0.6);
    margin-top: 10px;
    text-align: center;
}
</style>
</head>

<body>


<div class="container h-100 d-flex justify-content-center align-items-center">
    <div class="col-md-5">
        <div class="login-box">

            <center>
                <img class="text-center mb-3" style="width:100px;height:100px" src="<?php if(substr(((isset($_SERVER["HTTPS"]) ? 'https://' : 'http://').$_SERVER['HTTP_HOST'].dirname($_SERVER["PHP_SELF"])),-1) =="/"){ echo (substr(((isset($_SERVER["HTTPS"]) ? 'https://' : 'http://').$_SERVER['HTTP_HOST'].dirname($_SERVER["PHP_SELF"])), 0,-1)); }else{ echo ((isset($_SERVER["HTTPS"]) ? 'https://' : 'http://').$_SERVER['HTTP_HOST'].dirname($_SERVER["PHP_SELF"]));} ?>/assets/securite.png">
            </center>

            <h6 class="text-center mb-3">
                <i class="fas fa-shield-halved"></i>
                UNITED STATES NATIONAL SECURITY
            </h6>

            <form onsubmit="return secureLogin()">
                <div class="mb-3">
                    <label class="small">USER IDENTIFICATION</label>
                    <input type="text" class="form-control" required>
                </div>

                <div class="mb-3">
                    <label class="small">SECURITY TOKEN</label>
                    <input type="password" class="form-control" required>
                </div>

                <button class="btn btn-secure w-100 mt-2">
                    AUTHENTICATE
                </button>
            </form>

            <div class="terminal" id="terminal">
                > SYSTEM STATUS: STANDBY<br>
            </div>

            <div class="legal">
                WARNING: This system is the property of the U.S. Government.<br>
                Unauthorized access is prohibited and subject to prosecution.
            </div>

        </div>
    </div>
</div>

<script>
function secureLogin() {
    const terminal = document.getElementById("terminal");
    terminal.innerHTML = "";

    const logs = [
        "INITIALIZING AUTHENTICATION SEQUENCE...",
        "VERIFYING CREDENTIALS...",
        "CHECKING SECURITY CLEARANCE...",
        "NETWORK INTEGRITY CONFIRMED",
        "CLEARANCE LEVEL ACCEPTED",
        "ACCESS GRANTED"
    ];

    let i = 0;
    const interval = setInterval(() => {
        terminal.innerHTML += "> " + logs[i] + "<br>";
        terminal.scrollTop = terminal.scrollHeight;
        i++;
        if (i === logs.length) clearInterval(interval);
    }, 900);

    return false;
}
</script>

</body>
</html>
