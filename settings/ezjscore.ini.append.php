<?php /*

[ezjscServer]
# ezautosave::saveDraft and ::saveDraftPreview (the autosave of the edit form)
FunctionList[]=ezautosave

[ezjscServer_ezautosave]
Class=ezjscServerFunctionsAutosave
# Saving a draft needs ezjscore/call with the function list ezautosave. Administrators have it through full access, a role
# with ezjscore/call without a limitation (the site packages' Editor and Member roles) too; Exponential 6.0.15
# gives the Editor role of a new installation the function list (bin/php/addeditorpolicies.php --apply on an
# existing one). Anonymous users never store a draft, and every user only its own draft of an object it may edit.
Functions[]=ezautosave
RequirePolicy=enabled

*/ ?>
