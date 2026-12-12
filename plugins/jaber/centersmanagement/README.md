# CentersManagement plugin

This plugin installs hubs for expansion of many plugins.


## Installation
To install the **CentersManagement** plugin, clone it from GitLab into your WinterCMS plugins directory:
```bash 
cd plugins/ ; mkdir -p jaber ; cd jaber ; git clone git@gitlab.jaber.org:jaber1/centersmanagement.git ; cd ../../; 
```
# Requirements
The **CentersManagement** plugin requires several dependencies to function correctly. Follow the steps below to install each dependency.


1. Install jaber.listswitch
```bash 
cd plugins/ ; mkdir -p jaber ; cd jaber ; git clone git@gitlab.jaber.org:jaber1/listswitch.git ; cd ../../; 
```
2. Install winter.location
```bash 
composer require winter/wn-location-plugin; php artisan winter:up;  
```
3. Install winter.notes
```bash 
composer require winter/wn-notes-plugin; php artisan winter:up;  
```
4. Install winter.translate
```bash 
composer require winter/wn-translate-plugin; php artisan winter:up;  
```
5. Install jaber.backendlocalization
```bash 
cd plugins/ ; mkdir -p jaber ; cd jaber ; git clone git@gitlab.jaber.org:jaber1/backendlocalization.git ; cd ../../; 
```
6. Install jaber.supporttranslatelocationwinter
```bash 
cd plugins/ ; mkdir -p jaber ; cd jaber ; git clone git@gitlab.jaber.org:jaber1/supporttranslatelocationwinter.git ; cd ../../; 

6. Install jaber.listrevisionhistory
```bash 
cd plugins/ ; mkdir -p jaber ; cd jaber ; git clone git@gitlab.listrevisionhistory.org:jaber1/supporttranslatelocationwinter.git ; cd ../../; 
```


