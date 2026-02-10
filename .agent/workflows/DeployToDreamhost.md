---
description: Deploying New Site on DreamHost Shared Hosting
---

# Deploy New Site to DreamHost

This workflow outlines the process for setting up a new user and deploying a Git repository to a DreamHost shared hosting environment.

## Parameters Required
- `ssh_host`: The Host alias in local `~/.ssh/config` (e.g., `mazes`).
- `domain_name`: The full domain/host (e.g., `mazes.robnugen.com`).
- `github_repo_url`: The Git URL of the repo to deploy (e.g., `git@github.com:rob/mazes.robnugen.com.git`).

## Security Note
This workflow is designed to protect your private credentials.
- **Local Keys**: Steps involving local SSH keys (generation, configuration) are marked for **User Execution**. The agent does not read your private keys.
- **Agent Access**: The agent connects to the remote server using the SSH alias you configure. It relies on your system's SSH agent/config for authentication without handling the key material itself.

## Steps

### 1. User & Domain Setup (Manual - Rob)
1.  **Point DNS**: Ensure the domain's A record points to the DreamHost server IP.
2.  **Create Website/User**: In DreamHost Panel -> Websites -> Manage Websites -> Add Website.
    *   Create a new user for this website.
    *   **critical**: Note the initial password.
    *   **critical**: Enable "Secure Shell Access".

### 2. Local SSH Config (Gemini/Rob)
1.  **Generate Key** (if needed):
    ```bash
    ssh-keygen -t ed25519 -f ~/.ssh/id_ed25519_newsite
    ```
2.  **Configure `~/.ssh/config`**:
    Add an entry for the new host:
    ```
    Host <ssh_host>
        HostName <domain_name>
        User <new_user>
        IdentityFile ~/.ssh/<key_file>
        IdentitiesOnly yes
    ```

### 3. Establish Trust (Rob)
1.  **Copy Public Key**:
    ```bash
    scp ~/.ssh/<key_file>.pub <ssh_host>:authorized_keys
    ```
    *Note: verification requires the initial password.*
2.  **Verify Access**:
    ```bash
    ssh <ssh_host>
    ```
    *Should log in without password if key is set up correctly, or ask for password one last time.*

### 4. Server Setup (Gemini via SSH)
**Requires passwordless SSH access to `<ssh_host>`**.

1.  **Clone Helper Repo**:
    ```bash
    git clone https://github.com/thunderrabbit/new-DH-user-account.git
    ```
2.  **Run Setup Script**:
    ```bash
    cd new-DH-user-account
    ./setup.sh
    # This moves ~/authorized_keys to ~/.ssh/authorized_keys and sets permissions.
    ```
3.  **Secure Account** (Optional but Recommended):
    ```bash
    # This sets a random 432-char password, effectively disabling password login.
    ./password_fix.sh
    ```
4.  **Cleanup**:
    ```bash
    ./cleanup.sh
    ```

### 5. Deploy Site Repo
1.  **Generate Deploy Key** (on Server):
    ```bash
    ssh-keygen -t ed25519 -f ~/.ssh/id_ed25519_github
    cat ~/.ssh/id_ed25519_github.pub
    ```
    *Action*: Add this public key to the GitHub repository as a **Deploy Key**.

2.  **Clone Site Repo**:
    ```bash
    # Ensure directory is empty/doesn't exist or use a temp dir then move
    git clone <github_repo_url> <target_directory>
    # e.g., git clone git@github.com:... mazes.robnugen.com
    ```
