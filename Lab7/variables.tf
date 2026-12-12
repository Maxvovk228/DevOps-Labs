variable "instance_type" {
  description = "EC2 instance type"
  type        = string
  default     = "t3.micro"
}

variable "ami_id" {
  description = "Ubuntu AMI ID"
  type        = string
  default     = "ami-086cdc5fb4423be9f"
}

variable "instance_name" {
  description = "EC2 instance name"
  type        = string
  default     = "Lab7-Terraform-EC2"
}
