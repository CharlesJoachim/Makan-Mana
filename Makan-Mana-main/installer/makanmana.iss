; Makan Mana? - Windows installer (Inno Setup 6)
; Built by installer\build.ps1, which stages files into StageDir and runs:
;   ISCC.exe /DStageDir=<stage> /DOutputDir=<out> /DAppVersion=<ver> makanmana.iss
;
; Per-user install (no admin): %LOCALAPPDATA%\MakanMana
; Credentials are NOT embedded: a wizard page asks for the Supabase
; credentials file and copies it to {app}\.env.supabase.
;
; Silent install:  MakanMana-Setup.exe /VERYSILENT /CREDS="C:\path\SUPABASE_.txt" [/DIR=...] [/TASKS=...]

#ifndef StageDir
  #error StageDir not defined - run build.ps1
#endif
#ifndef OutputDir
  #define OutputDir "output"
#endif
#ifndef AppVersion
  #define AppVersion "1.0.0"
#endif

#define AppName "Makan Mana"
#define FirewallRule "Makan Mana (PHP)"

[Setup]
AppId={{6B0E8C2A-6D4E-4C55-9F0B-4D2B8E7A9C11}
AppName={#AppName}
AppVersion={#AppVersion}
AppVerName={#AppName} {#AppVersion}
AppPublisher=Makan Mana team (TAR UMT)
DefaultDirName={localappdata}\MakanMana
DisableDirPage=auto
DefaultGroupName={#AppName}
DisableProgramGroupPage=yes
PrivilegesRequired=lowest
PrivilegesRequiredOverridesAllowed=
OutputDir={#OutputDir}
OutputBaseFilename=MakanMana-Setup
SetupIconFile={#StageDir}\makanmana.ico
UninstallDisplayIcon={app}\makanmana.ico
UninstallDisplayName={#AppName}
Compression=lzma2/max
SolidCompression=yes
WizardStyle=modern
ArchitecturesAllowed=x64compatible
ArchitecturesInstallIn64BitMode=x64compatible
CloseApplications=no
SetupLogging=yes

[Tasks]
Name: "desktopicon"; Description: "Create Desktop shortcuts (Start + Stop)"; GroupDescription: "Shortcuts:"
Name: "firewall"; Description: "Allow phones on my Wi-Fi/hotspot to connect (Windows Firewall rule for PHP, Private networks only - asks for admin)"; GroupDescription: "Network:"; Flags: unchecked

[Files]
Source: "{#StageDir}\app\*";      DestDir: "{app}\app";      Flags: ignoreversion recursesubdirs createallsubdirs
Source: "{#StageDir}\php\*";      DestDir: "{app}\php";      Flags: ignoreversion recursesubdirs createallsubdirs
Source: "{#StageDir}\launcher\*"; DestDir: "{app}\launcher"; Flags: ignoreversion recursesubdirs
Source: "{#StageDir}\makanmana.ico"; DestDir: "{app}"; Flags: ignoreversion

[Dirs]
Name: "{app}\logs"
Name: "{app}\tmp"
Name: "{app}\app\uploads"

[Icons]
Name: "{group}\Start Makan Mana"; Filename: "{sys}\wscript.exe"; Parameters: """{app}\launcher\Makan Mana.vbs"""; WorkingDir: "{app}"; IconFilename: "{app}\makanmana.ico"; Comment: "Start the Makan Mana server and open it in the browser"
Name: "{group}\Stop Makan Mana"; Filename: "{sys}\wscript.exe"; Parameters: """{app}\launcher\Stop Makan Mana.vbs"""; WorkingDir: "{app}"; IconFilename: "{sys}\shell32.dll"; IconIndex: 27; Comment: "Stop the Makan Mana server"
Name: "{group}\Uninstall Makan Mana"; Filename: "{uninstallexe}"
Name: "{userdesktop}\Makan Mana"; Filename: "{sys}\wscript.exe"; Parameters: """{app}\launcher\Makan Mana.vbs"""; WorkingDir: "{app}"; IconFilename: "{app}\makanmana.ico"; Tasks: desktopicon
Name: "{userdesktop}\Stop Makan Mana"; Filename: "{sys}\wscript.exe"; Parameters: """{app}\launcher\Stop Makan Mana.vbs"""; WorkingDir: "{app}"; IconFilename: "{sys}\shell32.dll"; IconIndex: 27; Tasks: desktopicon

[Run]
Filename: "{sys}\wscript.exe"; Parameters: """{app}\launcher\Makan Mana.vbs"""; Description: "Start Makan Mana now"; Flags: postinstall nowait skipifsilent

[UninstallRun]
Filename: "powershell.exe"; Parameters: "-NoProfile -ExecutionPolicy Bypass -File ""{app}\launcher\stop.ps1"" -Quiet"; Flags: runhidden waituntilterminated; RunOnceId: "StopServer"

[UninstallDelete]
Type: files;          Name: "{app}\.env.supabase"
Type: filesandordirs; Name: "{app}\logs"
Type: filesandordirs; Name: "{app}\tmp"
Type: filesandordirs; Name: "{app}\app\uploads"
Type: dirifempty;     Name: "{app}\app"
Type: dirifempty;     Name: "{app}"

[Code]
var
  CredsPage: TInputFileWizardPage;

function DefaultCredsFile(): String;
begin
  Result := ExpandConstant('{param:CREDS|}');
  if Result <> '' then exit;
  if FileExists('C:\Users\User\Desktop\SUPABASE_.txt') then
    Result := 'C:\Users\User\Desktop\SUPABASE_.txt'
  else if FileExists(ExpandConstant('{userdesktop}\SUPABASE_.txt')) then
    Result := ExpandConstant('{userdesktop}\SUPABASE_.txt')
  else
    Result := '';
end;

function ExistingEnvFile(): String;
begin
  Result := ExpandConstant('{app}\.env.supabase');
end;

{ Only checks that the expected KEY names exist. Values are never shown. }
function LooksLikeCredsFile(const Path: String): Boolean;
var
  Lines: TArrayOfString;
  I: Integer;
  L: String;
  HasConn, HasPass: Boolean;
begin
  Result := False;
  if not LoadStringsFromFile(Path, Lines) then exit;
  HasConn := False; HasPass := False;
  for I := 0 to GetArrayLength(Lines) - 1 do begin
    L := Trim(Lines[I]);
    if (Pos('SUPABASE_DB_URL=', L) = 1) or (Pos('DATABASE_URL=', L) = 1) or (Pos('DB_HOST=', L) = 1) then HasConn := True;
    if (Pos('SUPABASE_DB_PASSWORD=', L) = 1) or (Pos('DB_PASSWORD=', L) = 1) or (Pos('SUPABASE_DB_URL=postgres', L) = 1) then HasPass := True;
  end;
  Result := HasConn and HasPass;
end;

procedure InitializeWizard();
begin
  CredsPage := CreateInputFilePage(wpSelectTasks,
    'Database credentials',
    'Pick the Supabase credentials file for Makan Mana.',
    'The file is copied to the install folder as .env.supabase and is never shown or uploaded. ' +
    'It must contain SUPABASE_DB_URL and SUPABASE_DB_PASSWORD (see .env.example). ' +
    'Leave empty to keep the credentials from a previous install.');
  CredsPage.Add('Credentials file (SUPABASE_.txt / .env.supabase):',
    'Text files (*.txt;*.env*)|*.txt;*.env*|All files|*.*', '.txt');
  CredsPage.Values[0] := DefaultCredsFile();
end;

function NextButtonClick(CurPageID: Integer): Boolean;
var
  F: String;
begin
  Result := True;
  if CurPageID = CredsPage.ID then begin
    F := Trim(CredsPage.Values[0]);
    if F = '' then begin
      if not FileExists(ExistingEnvFile()) then begin
        MsgBox('Please choose your Supabase credentials file. Ask your team lead for SUPABASE_.txt.', mbError, MB_OK);
        Result := False;
      end;
    end else if not FileExists(F) then begin
      MsgBox('File not found:' + #13#10 + F, mbError, MB_OK);
      Result := False;
    end else if not LooksLikeCredsFile(F) then begin
      Result := MsgBox('This file does not look like a Supabase credentials file ' +
        '(SUPABASE_DB_URL / SUPABASE_DB_PASSWORD not found). Use it anyway?',
        mbConfirmation, MB_YESNO) = IDYES;
    end;
  end;
end;

procedure CopyCredentials();
var
  F: String;
begin
  F := Trim(CredsPage.Values[0]);
  if F = '' then begin
    Log('No credentials file chosen; keeping existing .env.supabase if any.');
    exit;
  end;
  if not FileExists(F) then begin
    Log('Credentials file not found; skipped.');
    exit;
  end;
  if FileCopy(F, ExistingEnvFile(), False) then
    Log('Credentials file copied to .env.supabase.')
  else
    Log('ERROR: could not copy the credentials file.');
end;

function FirewallArgs(const Verb: String): String;
begin
  if Verb = 'add' then
    Result := 'advfirewall firewall add rule name="{#FirewallRule}" dir=in action=allow ' +
      'program="' + ExpandConstant('{app}\php\php.exe') + '" profile=private enable=yes'
  else
    Result := 'advfirewall firewall delete rule name="{#FirewallRule}"';
end;

{ Adds/deletes the firewall rule. Elevates with UAC when needed; if the user
  declines (or we are silent and not admin) the step is skipped. }
procedure RunNetsh(const Verb: String; AllowPrompt: Boolean);
var
  Code: Integer;
  Args: String;
begin
  Args := FirewallArgs(Verb);
  if IsAdmin() then begin
    if Verb = 'add' then Exec(ExpandConstant('{sys}\netsh.exe'), FirewallArgs('delete'), '', SW_HIDE, ewWaitUntilTerminated, Code);
    if Exec(ExpandConstant('{sys}\netsh.exe'), Args, '', SW_HIDE, ewWaitUntilTerminated, Code) and (Code = 0) then
      Log('Firewall rule ' + Verb + ': OK')
    else
      Log('Firewall rule ' + Verb + ' failed, code ' + IntToStr(Code));
  end else if AllowPrompt then begin
    if ShellExec('runas', ExpandConstant('{sys}\netsh.exe'), Args, '', SW_HIDE, ewWaitUntilTerminated, Code) and (Code = 0) then
      Log('Firewall rule ' + Verb + ' (elevated): OK')
    else begin
      Log('Firewall rule ' + Verb + ' skipped (not elevated / declined).');
      if (Verb = 'add') and not WizardSilent() then
        MsgBox('The Windows Firewall rule was not added (administrator rights are needed). ' +
          'Makan Mana still works on this PC. When Windows asks about PHP the first time, ' +
          'tick "Private networks" to let phones connect.', mbInformation, MB_OK);
    end;
  end else
    Log('Firewall rule ' + Verb + ' skipped (not elevated, silent).');
end;

{ Upgrade/reinstall: stop a running server first, otherwise php.exe and its
  DLLs are locked and [Files] fails with "Access is denied". }
function PrepareToInstall(var NeedsRestart: Boolean): String;
var
  StopScript: String;
  Code: Integer;
begin
  Result := '';
  StopScript := ExpandConstant('{app}\launcher\stop.ps1');
  if FileExists(StopScript) then begin
    if Exec('powershell.exe', '-NoProfile -ExecutionPolicy Bypass -File "' + StopScript + '" -Quiet',
            '', SW_HIDE, ewWaitUntilTerminated, Code) then
      Log('Stopped running server before install (exit ' + IntToStr(Code) + ').')
    else
      Log('Could not run stop.ps1 before install.');
    Sleep(500); { let Windows release the file handles }
  end;
end;

procedure CurStepChanged(CurStep: TSetupStep);
begin
  if CurStep = ssPostInstall then begin
    CopyCredentials();
    if WizardIsTaskSelected('firewall') then
      RunNetsh('add', not WizardSilent());
  end;
end;

function FirewallRuleExists(): Boolean;
var
  Code: Integer;
begin
  Result := Exec(ExpandConstant('{sys}\netsh.exe'),
    'advfirewall firewall show rule name="{#FirewallRule}"', '', SW_HIDE, ewWaitUntilTerminated, Code) and (Code = 0);
end;

procedure CurUninstallStepChanged(CurUninstallStep: TUninstallStep);
begin
  if (CurUninstallStep = usUninstall) and FirewallRuleExists() then
    RunNetsh('delete', not UninstallSilent());
end;
