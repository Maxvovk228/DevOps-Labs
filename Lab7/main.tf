terraform {
  required_providers {
    aws = {
      source  = "hashicorp/aws"
      version = "~> 6.23"
    }
  }
}

provider "aws" {
  region  = "eu-north-1"
  profile = "default"
}

data "aws_security_group" "lab7" {
  name   = "launch-wizard-1"
  vpc_id = "vpc-0519c1e7721513850"
}

resource "aws_instance" "ec2_instance" {
  ami                         = var.ami_id
  instance_type               = var.instance_type
  key_name                    = "lab7-key"
  associate_public_ip_address = true

  vpc_security_group_ids = [
    data.aws_security_group.lab7.id
  ]

  root_block_device {
    volume_size           = 8
    volume_type           = "gp3"
    delete_on_termination = true
  }

  tags = {
    Name = var.instance_name
  }
}

output "public_ip" {
  value = aws_instance.ec2_instance.public_ip
}

output "instance_id" {
  value = aws_instance.ec2_instance.id
}
