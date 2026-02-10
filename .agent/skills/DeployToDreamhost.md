---
description: Deploying New Site on Dreamhost Shared Hosting
---

# Deploy New Site to Dreamhost

This skill outlines the process for setting up a new user and deploying a Git repository to a DreamHost shared hosting environment, based on the `new-DH-user-account` workflow.

## Pre-requisites
-   A DreamHost account.
-   A registered domain (or subdomain) on DreamHost.
-   Local SSH key pair.

## Steps

### 1. User & Domain Setup (Manual - Rob)
1.  **Point DNS**: Ensure the domain's A record points to the DreamHost server IP (if not using DH nameservers).
2.  **Create Website/User**: In DreamHost Panel -> Websites -> Manage Websites -> Add Website.
    *   Create a new user for this website.
    *   **Note the initial password**.
3.  **Enable Shell**: Ensure the user has "Secure Shell Access" enabled.

### 2. Local SSH Config (Gemini/Rob)
1.  **Generate Key** (if needed): `ssh-keygen -t ed25519 -f ~/.ssh/id_ed25519_newsite`
2.  **Configure `.ssh/config`**:
    Add an entry for the new host:
    ```
    Host <ssh_server_name>
        HostName <new_server_url>
        User <new_user>
        IdentityFile ~/.ssh/<key_file>
        IdentitiesOnly yes
    ```

### 3. Establish Trust (Rob)
1.  **Copy Public Key**:
    `scp ~/.ssh/<key_file>.pub <ssh_server_name>:authorized_keys`
    (Requires initial password).
2.  **Verify Access**:
    `ssh <ssh_server_name>`
    (Should ask for password one last time or login if keys are already set up).

### 4. Server Setup (Gemini via SSH)
Once SSH access is verified:
1.  **Clone Helper Repo**:
    `git clone https://github.com/thunderrabbit/new-DH-user-account.git`
2.  **Setup Environment**:
    ```bash
    cd new-DH-user-account
    ./setup.sh
    exit
    ```
    (Log out and log back in to ensure environment changes take effect).

3.  **Secure Account** (Optional/Recommended):
    ```bash
    cd ~/new-DH-user-account
    ./password_fix.sh
    ```
    (Scrambles the password to prevent password-based logins).

4.  **Cleanup**:
    `~/new-DH-user-account/cleanup.sh`

### 5. Deploy Site Repo
1.  **Generate Deploy Key** (on Server):
    `ssh-keygen -t ed25519`
    (Add pub key to GitHub repo as Deploy Key).
2.  **Clone Site Repo**:
    `git clone <new_server_github_repo> <target_directory>`
    (e.g., `git clone git@github.com:rob/mazes.git mazes.robnugen.com`)

## Parameters Required
-   `ssh_server_name`: The Host alias in local config (e.g., `mazes`).
-   `new_server_url`: The full domain/host (e.g., `mazes.robnugen.com`).
-   `new_server_github_repo`: The Git URL of the repo to deploy.
