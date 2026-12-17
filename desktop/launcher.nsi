; ============================================================
; God's Way Stock Manager — Password-Protected Installer Launcher
; Wraps the real NSIS installer (setup-core.exe) behind a
; password dialog. Only clients with the correct password can
; proceed to installation.
;
; Build with:  makensis launcher.nsi  (from desktop\ folder)
; Output:      dist\Gods Way Stock Manager Setup 0.1.0.exe
; ============================================================

!include "MUI2.nsh"
!include "nsDialogs.nsh"
!include "LogicLib.nsh"

; ── Metadata ────────────────────────────────────────────────
Name "God's Way Stock Manager"
OutFile "dist\Gods Way Stock Manager Setup 0.1.0.exe"
RequestExecutionLevel admin
ShowInstDetails nevershow
SetCompressor /SOLID lzma

; ── Version info ────────────────────────────────────────────
VIProductVersion "0.1.0.0"
VIAddVersionKey "ProductName"      "God's Way Stock Manager"
VIAddVersionKey "CompanyName"      "God's Way Building & Plumbing Ltd"
VIAddVersionKey "FileDescription"  "God's Way Stock Manager Installer"
VIAddVersionKey "FileVersion"      "0.1.0"
VIAddVersionKey "LegalCopyright"   "God's Way Building & Plumbing Ltd"

; ── UI ──────────────────────────────────────────────────────
!define MUI_ABORTWARNING
!define MUI_ICON "company-icon.ico"
!define MUI_WELCOMEPAGE_TITLE "God's Way Stock Manager"
!define MUI_WELCOMEPAGE_TEXT "Welcome to the God's Way Stock Manager setup.$\r$\n$\r$\nThis is licensed software. You will be asked for an installation password before setup begins.$\r$\n$\r$\nClick Next to continue."

; ── Pages ───────────────────────────────────────────────────
!insertmacro MUI_PAGE_WELCOME
Page custom PasswordPage PasswordPageLeave
!insertmacro MUI_PAGE_INSTFILES
!insertmacro MUI_LANGUAGE "English"

; ── Variables ────────────────────────────────────────────────
Var pwdDialog
Var pwdLabel
Var pwdCtrl
Var pwdShowCheck
Var pwdValue

; ── Password page ────────────────────────────────────────────
Function PasswordPage
  nsDialogs::Create 1018
  Pop $pwdDialog
  ${If} $pwdDialog == error
    Abort
  ${EndIf}

  ${NSD_CreateLabel} 0 0 100% 24u "This is licensed software. Enter the installation password provided by your vendor to continue."
  Pop $pwdLabel

  ${NSD_CreatePassword} 0 36u 100% 14u ""
  Pop $pwdCtrl

  ${NSD_CreateCheckbox} 0 56u 100% 12u "Show password"
  Pop $pwdShowCheck
  ${NSD_OnClick} $pwdShowCheck OnShowPasswordToggle

  nsDialogs::Show
FunctionEnd

Function OnShowPasswordToggle
  Pop $0
  ${NSD_GetText} $pwdCtrl $pwdValue
  ${NSD_GetState} $pwdShowCheck $0
  ${If} $0 == ${BST_CHECKED}
    SendMessage $pwdCtrl ${EM_SETPASSWORDCHAR} 0 0
  ${Else}
    SendMessage $pwdCtrl ${EM_SETPASSWORDCHAR} 42 0  ; 42 = ASCII '*'
  ${EndIf}
  SendMessage $pwdCtrl ${WM_SETTEXT} 0 "STR:$pwdValue"
FunctionEnd

Function PasswordPageLeave
  ${NSD_GetText} $pwdCtrl $pwdValue

  ; ── INSTALLATION PASSWORD ──────────────────────────────────
  ; Change this before distributing to each client.
  ; Note: $$ in NSIS is an escaped $ character.
  ${If} $pwdValue != "tHeAnGrYmAn@#$$2910"
    MessageBox MB_RETRYCANCEL|MB_ICONSTOP \
      "Incorrect password.$\r$\nPlease contact your software vendor." \
      IDRETRY retry IDCANCEL cancel
    cancel:
      Quit
    retry:
      SendMessage $HWNDPARENT 0x408 -1 0
      Return
  ${EndIf}
FunctionEnd

; ── Main install section ─────────────────────────────────────
Section "Install" SecInstall
  SetOutPath "$TEMP\gw-setup-tmp"

  ; Extract the real installer bundled into this launcher
  File "dist\internal\setup-core.exe"

  ; Launch the real installer (has its own UI)
  ExecWait '"$TEMP\gw-setup-tmp\setup-core.exe"' $0

  ; Cleanup
  Delete "$TEMP\gw-setup-tmp\setup-core.exe"
  RMDir "$TEMP\gw-setup-tmp"

  ${If} $0 != 0
    MessageBox MB_OK|MB_ICONSTOP "Installation failed or was cancelled."
  ${EndIf}
SectionEnd
