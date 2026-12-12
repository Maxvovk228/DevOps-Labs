# Laboratory work 7 — AWS EC2 and Terraform

## Objective

Learn cloud infrastructure deployment using AWS EC2
and Infrastructure as Code (IaC) with Terraform.

## Technologies

- AWS EC2
- Terraform v1.17.3
- AWS Provider v6.75.0
- AWS CLI v2
- Ubuntu 24.04 LTS
- Vagrant
- VirtualBox
- SSH

## Infrastructure

- Region: eu-north-1 (Stockholm)
- Instance type: t3.micro
- CPU: 2 vCPU
- RAM: 1 GiB
- Storage: 8 GiB gp3 SSD
- Operating system: Ubuntu 24.04 LTS

## Prerequisites

- AWS account and authenticated AWS CLI
- Existing VPC and security group launch-wizard-1
- Existing SSH key pair lab7-key
- Terraform installed

## Deployment commands

terraform init
terraform fmt
terraform validate
terraform plan
terraform apply

## State and outputs

terraform state list
terraform state show aws_instance.ec2_instance
terraform output

## Variables

Variables are defined in variables.tf.

Copy terraform.tfvars.example to terraform.tfvars
and adjust the values for your AWS environment.

Example CLI variable:

terraform plan -var="instance_name=Lab7-Terraform-EC2-v3"

## Infrastructure destruction

terraform plan -destroy
terraform destroy

## Results

- Created an EC2 instance manually using AWS Console.
- Connected to EC2 using SSH.
- Configured Terraform and AWS Provider.
- Created a second EC2 instance using Terraform.
- Verified Terraform state and outputs.
- Configured input variables.
- Updated infrastructure without instance replacement.
- Verified idempotency.
- Successfully destroyed Terraform-managed infrastructure.
- Successfully terminated the manually created instance.

## Security

AWS credentials, private SSH keys, Terraform state
and saved execution plans are excluded from Git.
