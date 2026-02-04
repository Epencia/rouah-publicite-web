Add-Type -AssemblyName System.Windows.Forms
Add-Type -AssemblyName System.Drawing
Add-Type -AssemblyName System.Web

# Chemin du fichier de config
$configFile = Join-Path -Path $PSScriptRoot -ChildPath "config.json"

# =====================
# CONFIGURATION
# =====================
function Save-Config($serial, $password) {
    $obj = @{
        Serial = $serial
        Password = $password
    }
    $obj | ConvertTo-Json | Out-File -Encoding UTF8 $configFile
}

function Load-Config {
    if (Test-Path $configFile) {
        try {
            return Get-Content $configFile -Raw | ConvertFrom-Json
        } catch {
            return $null
        }
    }
    return $null
}

function Is-ConfigValid($config) {
    if ($config -eq $null) { return $false }
    if ([string]::IsNullOrWhiteSpace($config.Serial)) { return $false }
    if ([string]::IsNullOrWhiteSpace($config.Password)) { return $false }
    return $true
}

# =====================
# FORMULAIRE INSTALLATION
# =====================
function Show-InstallForm {
    $form = New-Object System.Windows.Forms.Form
    $form.Text = "Installation - Saisie des identifiants"
    $form.Size = New-Object System.Drawing.Size(400,220)
    $form.StartPosition = "CenterScreen"
    $form.FormBorderStyle = "FixedDialog"
    $form.MaximizeBox = $false
    $form.MinimizeBox = $false
    $form.TopMost = $true
    $font = New-Object System.Drawing.Font("Segoe UI",10)
    
    $labelSerial = New-Object System.Windows.Forms.Label
    $labelSerial.Text = "Numéro de série :"
    $labelSerial.Location = New-Object System.Drawing.Point(20,20)
    $labelSerial.AutoSize = $true
    $labelSerial.Font = $font
    $form.Controls.Add($labelSerial)
    
    $textSerial = New-Object System.Windows.Forms.TextBox
    $textSerial.Location = New-Object System.Drawing.Point(20,45)
    $textSerial.Width = 340
    $textSerial.Font = $font
    $form.Controls.Add($textSerial)
    
    $labelPass = New-Object System.Windows.Forms.Label
    $labelPass.Text = "Mot de passe :"
    $labelPass.Location = New-Object System.Drawing.Point(20,80)
    $labelPass.AutoSize = $true
    $labelPass.Font = $font
    $form.Controls.Add($labelPass)
    
    $textPass = New-Object System.Windows.Forms.TextBox
    $textPass.Location = New-Object System.Drawing.Point(20,105)
    $textPass.Width = 340
    $textPass.PasswordChar = '*'
    $textPass.Font = $font
    $form.Controls.Add($textPass)
    
    $btnOK = New-Object System.Windows.Forms.Button
    $btnOK.Text = "Valider"
    $btnOK.Location = New-Object System.Drawing.Point(140,140)
    $btnOK.Size = New-Object System.Drawing.Size(100,30)
    $btnOK.Font = $font
    $btnOK.BackColor = [System.Drawing.Color]::SteelBlue
    $btnOK.ForeColor = [System.Drawing.Color]::White
    $btnOK.FlatStyle = 'Flat'
    $form.Controls.Add($btnOK)
    
    $dialogResult = $false
    $btnOK.Add_Click({
        if ($textSerial.Text -and $textPass.Text) {
            Save-Config $textSerial.Text $textPass.Text
            $global:correctSerial = $textSerial.Text
            $global:correctPassword = $textPass.Text
            $dialogResult = $true
            $form.Close()
        }
    })
    
    $form.ShowDialog() | Out-Null
    return $dialogResult
}

# =====================
# CHARGEMENT CONFIG
# =====================
$config = Load-Config
if (Is-ConfigValid $config) {
    $correctSerial = $config.Serial
    $correctPassword = $config.Password
}
else {
    while (-not (Show-InstallForm)) {
        if ([System.Windows.Forms.MessageBox]::Show(
            "Voulez-vous quitter l'initialisation ?",
            "Quitter",
            "YesNo",
            "Question"
        ) -eq "Yes") {
            exit
        }
    }
}

# =====================
# VARIABLES QR / TENTATIVES
# =====================
$global:failedAttempts = 0
$global:qrUrl = "https://www.rouah.net/geo/position/$correctSerial"

function Show-QRCode {
    $form = New-Object System.Windows.Forms.Form
    $form.Text = "QRcode de récupération"
    $form.Size = New-Object System.Drawing.Size(360,400)
    $form.StartPosition = "CenterScreen"
    $form.TopMost = $true
    $form.FormBorderStyle = "FixedDialog"
    
    $label = New-Object System.Windows.Forms.Label
    $label.Text = "Scannez ce QR code pour obtenir le code d'accès"
    $label.AutoSize = $true
    $label.Location = New-Object System.Drawing.Point(20,15)
    $label.Width = 10
    $form.Controls.Add($label)
    
    $picture = New-Object System.Windows.Forms.PictureBox
    $picture.Size = New-Object System.Drawing.Size(300,300)
    $picture.Location = New-Object System.Drawing.Point(20,45)
    $picture.SizeMode = "StretchImage"
    $encoded = [System.Web.HttpUtility]::UrlEncode($global:qrUrl)
    $picture.Load("https://api.qrserver.com/v1/create-qr-code/?size=300x300&data=$encoded&color=0000FF")
    $form.Controls.Add($picture)
    
    [void]$form.ShowDialog()
}

# =====================
# FENÊTRE PRINCIPALE (Design NSA-style amélioré, libellés en français, boutons sur la même ligne)
# =====================
$mainForm = New-Object System.Windows.Forms.Form
$mainForm.Text = "Rouah | Code d'authentification"
$mainForm.WindowState = "Maximized"
$mainForm.FormBorderStyle = "None"
$mainForm.BackColor = [System.Drawing.Color]::FromArgb(0, 0, 0)  # Fond noir
$mainForm.TopMost = $true
$mainForm.KeyPreview = $true

$panel = New-Object System.Windows.Forms.Panel
$panel.Size = New-Object System.Drawing.Size(500, 250)
$panel.BackColor = [System.Drawing.Color]::FromArgb(30, 30, 30)
$panel.BorderStyle = 'FixedSingle'
$panel.ForeColor = [System.Drawing.Color]::White

# Coins arrondis
$radius = 20
$path = New-Object System.Drawing.Drawing2D.GraphicsPath
$path.AddArc(0, 0, $radius, $radius, 180, 90)
$path.AddArc($panel.Width - $radius, 0, $radius, $radius, 270, 90)
$path.AddArc($panel.Width - $radius, $panel.Height - $radius, $radius, $radius, 0, 90)
$path.AddArc(0, $panel.Height - $radius, $radius, $radius, 90, 90)
$path.CloseFigure()
$panel.Region = New-Object System.Drawing.Region($path)

$mainForm.Controls.Add($panel)

$mainForm.Add_Resize({
    $panel.Location = New-Object System.Drawing.Point(
        [Math]::Max(0, ($mainForm.ClientSize.Width - $panel.Width) / 2),
        [Math]::Max(0, ($mainForm.ClientSize.Height - $panel.Height) / 2)
    )
})

# Polices
$font = New-Object System.Drawing.Font("Courier New", 12)
$fontBold = New-Object System.Drawing.Font("Courier New", 18, [System.Drawing.FontStyle]::Bold)
$fontWarning = New-Object System.Drawing.Font("Courier New", 10, [System.Drawing.FontStyle]::Italic)

# En-tête
$headerLabel = New-Object System.Windows.Forms.Label
$headerLabel.Text = "Système d'authentification"
$headerLabel.Font = $fontBold
$headerLabel.AutoSize = $true
$headerLabel.Location = New-Object System.Drawing.Point(50, 20)
$headerLabel.ForeColor = [System.Drawing.Color]::LightBlue
$panel.Controls.Add($headerLabel)

# Instruction
$label = New-Object System.Windows.Forms.Label
$label.Text = "Entrez votre code d'accès :"
$label.Font = $font
$label.AutoSize = $true
$label.Location = New-Object System.Drawing.Point(50, 70)
$panel.Controls.Add($label)

# Champ mot de passe
$passwordBox = New-Object System.Windows.Forms.TextBox
$passwordBox.PasswordChar = '*'
$passwordBox.Size = New-Object System.Drawing.Size(350, 30)
$passwordBox.Location = New-Object System.Drawing.Point(50, 100)
$passwordBox.BackColor = [System.Drawing.Color]::FromArgb(50, 50, 50)
$passwordBox.ForeColor = [System.Drawing.Color]::White
$passwordBox.Font = $font
$panel.Controls.Add($passwordBox)

# Bouton Afficher/Masquer → icône œil
$showPassButton = New-Object System.Windows.Forms.Button
$showPassButton.Size = New-Object System.Drawing.Size(40, 30)  # Plus petit car il n'y a plus de texte
$showPassButton.Location = New-Object System.Drawing.Point(410, 100)
$showPassButton.FlatStyle = 'Flat'
$showPassButton.BackColor = [System.Drawing.Color]::FromArgb(50, 50, 50)
$showPassButton.ForeColor = [System.Drawing.Color]::White
$showPassButton.Font = New-Object System.Drawing.Font("Segoe UI Symbol", 14)  # Police qui supporte bien les emojis/Unicode
$showPassButton.Text = "👁️"  # Œil ouvert par défaut

$panel.Controls.Add($showPassButton)

# Gestion du clic : alterner entre œil ouvert et œil barré + afficher/masquer le mot de passe
$showPassButton.Add_Click({
    if ($passwordBox.PasswordChar -eq '*') {
        $passwordBox.PasswordChar = $null           # Afficher le texte
        $showPassButton.Text = "👁️‍🦰"               # Œil barré (indique que c'est visible)
    } else {
        $passwordBox.PasswordChar = '*'             # Masquer le texte
        $showPassButton.Text = "👁️"                 # Œil ouvert (indique que c'est masqué)
    }
})

# Panel pour aligner les deux boutons principaux sur la même ligne
$buttonsPanel = New-Object System.Windows.Forms.Panel
$buttonsPanel.Size = New-Object System.Drawing.Size(400, 50)
$buttonsPanel.Location = New-Object System.Drawing.Point(50, 150)
$panel.Controls.Add($buttonsPanel)

# Bouton Valider
$validateButton = New-Object System.Windows.Forms.Button
$validateButton.Text = "Se connecter"
$validateButton.Size = New-Object System.Drawing.Size(180, 40)
$validateButton.Location = New-Object System.Drawing.Point(0, 0)
$validateButton.BackColor = [System.Drawing.Color]::DarkGreen
$validateButton.ForeColor = [System.Drawing.Color]::White
$validateButton.FlatStyle = 'Flat'
$validateButton.Font = $font
$buttonsPanel.Controls.Add($validateButton)

# Bouton QR (Contourner)
$bypassButton = New-Object System.Windows.Forms.Button
$bypassButton.Text = "Récupération"
$bypassButton.Size = New-Object System.Drawing.Size(180, 40)
$bypassButton.Location = New-Object System.Drawing.Point(200, 0)
$bypassButton.BackColor = [System.Drawing.Color]::DarkRed
$bypassButton.ForeColor = [System.Drawing.Color]::White
$bypassButton.FlatStyle = 'Flat'
$bypassButton.Font = $font
$buttonsPanel.Controls.Add($bypassButton)


# Fonction de vérification
function CheckPassword {
    if ($passwordBox.Text -eq $correctPassword) {
        $mainForm.Close()
    } else {
        $global:failedAttempts++
        if ($global:failedAttempts -ge 2) {
            Show-QRCode
        } else {
            [System.Windows.Forms.MessageBox]::Show("Code d'accès incorrect.", "Accès refusé", "OK", "Error")
        }
        $passwordBox.Clear()
        $passwordBox.Focus()
    }
}

$validateButton.Add_Click({ CheckPassword })
$passwordBox.Add_KeyDown({ if ($_.KeyCode -eq "Enter") { CheckPassword } })
$bypassButton.Add_Click({ Show-QRCode })
$mainForm.Add_KeyDown({ if ($_.KeyCode -eq "Escape") { $mainForm.Close() } })

[void]$mainForm.ShowDialog()