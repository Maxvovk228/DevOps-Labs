# Laboratory Work 8 — Ansible

## Objective

Learn configuration management and infrastructure
automation using Ansible, SSH, YAML and Jinja2.

## Technologies

- Vagrant
- Oracle VirtualBox
- Ubuntu 24.04.3 LTS
- Ansible 9.2.0
- Ansible Core 2.16.3
- Python 3.12.3
- Jinja2 3.1.2
- Nginx 1.24.0
- Apache 2.4.58

## Infrastructure

| Host | IP address | Role |
|---|---|---|
| control | 192.168.56.20 | Ansible Controller |
| lb01 | 192.168.56.21 | Nginx Load Balancer |
| app01 | 192.168.56.22 | Apache Web Server |
| app02 | 192.168.56.23 | Apache Web Server |

## Architecture

Client -> Nginx Load Balancer -> Apache Web Servers

The load balancer distributes HTTP requests between
app01 and app02 using the Round Robin algorithm.

## Environment setup

Start the virtual machines:

    vagrant up --provider=virtualbox
    vagrant status
    vagrant ssh control

Install Ansible on the control node:

    sudo apt update
    sudo apt install -y ansible

Configure SSH key authentication from control
to lb01, app01 and app02 before running Ansible.

Place the private key at:

    ~/.ssh/lab8_ed25519

The public key must be added to authorized_keys
on all managed nodes.

Copy the Ansible project into ~/ansiblework
and execute commands from that directory.

## Inventory and connectivity

    ansible-inventory --graph
    ansible all -m ping

## Ad-hoc commands

    ansible all -m command -a "hostname"
    ansible all -m command -a "uptime"
    ansible all -m command -a "free -h"

## Deployment

    ansible-playbook playbooks/list.yml
    ansible-playbook playbooks/webserver.yml
    ansible-playbook playbooks/loadbalancer.yml

Alternatively, deploy the entire configuration:

    ansible-playbook site.yml

## Load balancing test

    for i in {1..10}; do
        curl -s http://192.168.56.21 | grep "<h1>"
    done

## Failover test

Stop Apache on app01:

    ansible app01 -b -m service -a "name=apache2 state=stopped"

Verify that app02 handles HTTP requests.

Restore the desired configuration:

    ansible-playbook playbooks/webserver.yml

## Test results

| Scenario | app01 | app02 |
|---|---|---|
| Normal operation | 5 | 5 |
| app01 failure | 0 | 10 |
| After recovery | 5 | 5 |

- All 30 test requests returned the expected pages.
- SSH authentication was successful.
- All managed nodes were reachable.
- Nginx configuration validation was successful.
- Repeated playbook execution confirmed idempotency.
- Backend failover and recovery were verified.

The load balancer itself remains a single point of failure.

## Security

Private SSH keys and local Vagrant machine data
must not be committed to GitHub.

## Author

Maksym Vovk
Lviv Polytechnic National University
