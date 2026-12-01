# Лабораторна робота №6 — Kubernetes та Minikube

## Мета роботи

Ознайомитися з архітектурою Kubernetes, розгорнути локальний кластер Minikube та отримати практичні навички роботи з Pod, Deployment, Service, ConfigMap, Rolling Update і моніторингом ресурсів.

## Середовище виконання

- Хост: Windows, PowerShell; гостьова ОС: Ubuntu 24.04.3 LTS (Vagrant + VirtualBox).
- Ресурси VM: 4 vCPU, 6144 МБ RAM (конфігурація VirtualBox).
- Minikube v1.39.0, драйвер Docker; Kubernetes v1.37.0; kubectl v1.37.3.
- Контейнерне середовище вузла Kubernetes: containerd 2.3.4.
- Python 3.10, Flask, Nginx.

## Структура проєкту

```text
Lab6-Kubernetes/
├── flask/
│   ├── app-v1.py
│   ├── app.py
│   └── Dockerfile
├── manifests/
│   ├── nginx-pod.yaml
│   ├── nginx-pod-service.yaml
│   ├── nginx-deployment.yaml
│   ├── nginx-deployment-service.yaml
│   ├── flask-configmap.yaml
│   ├── flask-deployment.yaml
│   ├── flask-nodeport.yaml
│   └── flask-loadbalancer.yaml
├── screenshots/
└── README.md
```

## 1. Підготовка та запуск кластера

У Windows у папці з Vagrantfile:

```powershell
vagrant up
vagrant ssh
```

У гостьовій Ubuntu з установленим Docker, Minikube та kubectl:

```bash
free -h
nproc
docker ps
minikube version
kubectl version --client
minikube start --driver=docker --cpus=3 --memory=4096
kubectl get nodes
kubectl get pods -A
```

У разі відсутності доступу до Docker для користувача Vagrant можна додати його до групи `docker` та повторно увійти в сесію. Членство в цій групі фактично надає привілеї рівня root, тому це налаштування застосовується лише в навчальній VM.

```bash
sudo usermod -aG docker vagrant
newgrp docker
```

Вузол `minikube` перейшов у стан `Ready`. Системні компоненти запущені.

![Середовище](screenshots/01-kubernetes-environment.png)
![Кластер](screenshots/02-minikube-cluster.png)

### Архітектура

Control plane керує станом кластера: API Server приймає запити, etcd зберігає стан, Scheduler обирає вузол для Pod, Controller Manager узгоджує фактичний і бажаний стан. На вузлі kubelet керує запуском Pod, containerd виконує контейнери, а kube-proxy забезпечує мережеву обробку трафіку Service. У цій лабораторній Minikube використано як локальний одновузловий кластер.

## 2. Kubernetes Dashboard

У окремій SSH-сесії Ubuntu:

```bash
minikube dashboard --url --port=8001
```

У новій вкладці Windows PowerShell у папці Vagrantfile:

```powershell
vagrant ssh -- -L 8001:127.0.0.1:8001
```

Відкрити URL, який вивела команда Dashboard, через `http://127.0.0.1:8001`. Сесії проксі й тунелю залишити відкритими.

![Dashboard](screenshots/03-kubernetes-dashboard.png)

## 3. Створення Pod з Nginx

```bash
kubectl run web-pod --image=nginx --port=80
kubectl wait --for=condition=Ready pod/web-pod --timeout=300s
kubectl get pods -o wide
kubectl describe pod web-pod
kubectl expose pod web-pod --type=NodePort --port=80
kubectl get svc web-pod
minikube service web-pod --url
```

У виконаній роботі IP вузла — `192.168.49.2`, NodePort — `31973`. Для перевірки з Ubuntu використано адресу `http://192.168.49.2:31973`. У Windows створено SSH-тунель:

```powershell
vagrant ssh -- -L 8082:192.168.49.2:31973
```

Браузер Windows: `http://localhost:8082`. Під час повторного розгортання потрібно підставляти фактичні IP та NodePort.

![Pod](screenshots/04-nginx-pod.png)
![NodePort](screenshots/05-nginx-nodeport-service.png)
![Nginx у браузері](screenshots/06-nginx-browser.png)

## 4. Deployment, масштабування та Self-healing

```bash
kubectl create deployment web-deploy --image=nginx
kubectl scale deployment web-deploy --replicas=3
kubectl rollout status deployment/web-deploy --timeout=300s
kubectl get deployments
kubectl get replicasets
kubectl get pods -o wide
kubectl expose deployment web-deploy --type=NodePort --port=80
kubectl describe svc web-deploy
minikube service web-deploy --url
```

Deployment підтримує бажану кількість реплік через ReplicaSet. Service обирає Pod за labels і надає стабільну точку доступу. Під час роботи отримано 3 готові репліки та 3 endpoints. NodePort сервісу — `30804`.

```powershell
vagrant ssh -- -L 8083:192.168.49.2:30804
```

Браузер: `http://localhost:8083`.

Для перевірки Self-healing було видалено один Pod Deployment, після чого ReplicaSet створив новий. При повторенні спочатку отримати актуальні імена:

```bash
kubectl get pods -l app=web-deploy
kubectl delete pod "$(kubectl get pods -l app=web-deploy -o jsonpath='{.items[0].metadata.name}')"
kubectl rollout status deployment/web-deploy --timeout=300s
kubectl get pods -l app=web-deploy -o wide
```

![Масштабування](screenshots/07-deployment-scaling.png)
![Service Deployment](screenshots/08-deployment-service.png)
![Браузер](screenshots/08a-deployment-browser.png)
![Self-healing](screenshots/09-kubernetes-self-healing.png)

## 5. Власний Flask-застосунок, версія 1.0

У папці `flask/` є збережений код `app-v1.py` та фінальний `app.py` (2.0). Dockerfile копіює саме `app.py`, тому для повторного збирання версії 1.0 використовуємо окремий тимчасовий build context, не перезаписуючи фінальний код:

```bash
cd flask
build_dir=$(mktemp -d)
cp Dockerfile "$build_dir/Dockerfile"
cp app-v1.py "$build_dir/app.py"
docker build -t flask-k8s-app:1.0 "$build_dir"
rm -r "$build_dir"
minikube image load flask-k8s-app:1.0
kubectl create deployment flask-app --image=flask-k8s-app:1.0
kubectl rollout status deployment/flask-app --timeout=300s
kubectl expose deployment flask-app --type=NodePort --port=5000 --target-port=5000
minikube service flask-app --url
```

У виконаній роботі образ завантажено через `minikube image load`, оскільки runtime вузла — containerd. Flask слухає `0.0.0.0:5000`. Перша версія повертає `Hello from Flask app on Kubernetes!`.

NodePort — `31172`. SSH-тунель у Windows:

```powershell
vagrant ssh -- -L 8084:192.168.49.2:31172
```

Браузер: `http://localhost:8084`.

![Образ](screenshots/10-flask-image-build.png)
![Flask Deployment та Service](screenshots/11-flask-deployment-service.png)
![Flask v1](screenshots/12-flask-browser.png)

## 6. ConfigMap

```bash
kubectl create configmap flask-config \
  --from-literal=APP_NAME="Kubernetes Flask App" \
  --from-literal=APP_ENV=development \
  --from-literal=APP_MESSAGE="Hello from ConfigMap!"
kubectl describe configmap flask-config
kubectl set env deployment/flask-app --from=configmap/flask-config
kubectl rollout status deployment/flask-app --timeout=300s
kubectl exec deployment/flask-app -- printenv | grep '^APP_'
```

ConfigMap відокремлює несекретну конфігурацію від образу застосунку. У фінальному маніфесті використано еквівалентне підключення всіх ключів через `envFrom`. Зміни значень змінних середовища в уже запущеному контейнері потребують створення нового Pod.

![ConfigMap](screenshots/13-flask-configmap.png)

## 7. Rolling Update до версії 2.0

У папці `flask/` з фінальним `app.py`:

```bash
docker build -t flask-k8s-app:2.0 .
minikube image load flask-k8s-app:2.0
minikube image ls | grep flask-k8s-app
kubectl set image deployment/flask-app flask-k8s-app=flask-k8s-app:2.0
kubectl rollout status deployment/flask-app --timeout=300s
kubectl rollout history deployment/flask-app
kubectl get pods -l app=flask-app -o wide
kubectl get deployment flask-app -o jsonpath='{.spec.template.spec.containers[*].image}'
```

Отримано 3 ревізії Deployment: початкове розгортання, підключення ConfigMap та оновлення образу. Новий Pod запущено, старий завершує роботу; Service залишився тим самим. Наявність readiness probe та безперервність під навантаженням окремо не тестувалися.

Перевірена відповідь v2.0:

```json
{
  "application": "Kubernetes Flask App",
  "environment": "development",
  "message": "Hello from ConfigMap!",
  "version": "2.0"
}
```

![Rolling Update і Flask v2](screenshots/14-15-flask-rolling-update.png)

## 8. LoadBalancer

```bash
kubectl expose deployment flask-app --name=flask-loadbalancer --type=LoadBalancer --port=80 --target-port=5000
```

В окремій сесії Ubuntu:

```bash
minikube tunnel
```

В основній сесії:

```bash
kubectl get services
kubectl describe service flask-loadbalancer
LB_IP=$(kubectl get svc flask-loadbalancer -o jsonpath='{.status.loadBalancer.ingress[0].ip}')
curl "http://$LB_IP"
```

У виконаній роботі отримано External IP `10.105.205.180`, порт 80, TargetPort 5000. Minikube Tunnel створив маршрут `10.96.0.0/12 -> 192.168.49.2`. Отримано коректну JSON-відповідь. Це локальна емуляція LoadBalancer, а не публічна IP-адреса в Інтернеті. Тунель слід залишити активним під час перевірки.

![LoadBalancer](screenshots/16-flask-loadbalancer.png)

## 9. Metrics Server

```bash
minikube addons enable metrics-server
kubectl get pods -n kube-system
kubectl rollout status deployment/metrics-server -n kube-system --timeout=300s
kubectl top nodes
kubectl top pods
kubectl top pods -A
```

Якщо метрики ще недоступні, повторити команди `kubectl top` після завершення першого циклу збору метрик.

Результати одного вимірювання:

| Ресурс | CPU | RAM |
|---|---:|---:|
| Вузол Minikube | 1799m (44%) | 765Mi (12%) |
| Flask | 1m | 20Mi |
| Nginx (кожен із чотирьох Pod) | 0m (округлено) | 4Mi |

`m` — тисячна частина процесорного ядра; `Mi` — мебібайт. Показники є моментним вимірюванням, а не результатом навантажувального тесту.

![Метрики](screenshots/17-kubernetes-metrics.png)

## 10. Повторне розгортання фінальної конфігурації через YAML

Це альтернативний спосіб розгортання фінального стану у свіжому локальному кластері; не потрібно одночасно повторювати всі імперативні команди з попередніх розділів. З кореня `Lab6-Kubernetes/`:

```bash
minikube start --driver=docker --cpus=3 --memory=4096
docker build -t flask-k8s-app:2.0 ./flask
minikube image load flask-k8s-app:2.0
kubectl apply -f manifests/
kubectl rollout status deployment/web-deploy --timeout=300s
kubectl rollout status deployment/flask-app --timeout=300s
kubectl get pods -o wide
kubectl get services
```

Для доступу через LoadBalancer запустити `minikube tunnel` в окремій сесії. Для Dashboard та Metrics Server повторити відповідні команди з розділів 2 і 9. IP-адреси та NodePort визначати за актуальним виводом `kubectl get services` і `minikube service ... --url`.

Маніфести перевірено командою `kubectl apply --dry-run=client -f . --request-timeout=15s` у папці `manifests/`. Усі вісім ресурсів пройшли клієнтську перевірку. Попередження про відсутню анотацію last-applied-configuration стосувалися ресурсів, раніше створених імперативними командами. Повторне розгортання з нуля виключно через YAML окремо не виконувалося.

## 11. Завершення роботи

Після перевірки припинити Dashboard-проксі й Minikube Tunnel натисканням Ctrl+C у відповідних сесіях, закрити SSH-тунелі, потім виконати в Ubuntu:

```bash
minikube stop
minikube status
```

Для наступного запуску використати `minikube start --driver=docker`. Не використовувати `minikube delete`, якщо потрібно зберегти створені ресурси для захисту.

## Висновок

Під час лабораторної роботи я розгорнув локальний кластер Kubernetes за допомогою Minikube, створив Pod і Deployment з Nginx, перевірив масштабування до трьох реплік та автоматичне відновлення Pod. Розгорнув власний Flask-застосунок, передав конфігурацію через ConfigMap, оновив образ до версії 2.0 за допомогою Rolling Update, перевірив мережевий доступ через NodePort і LoadBalancer. Активував Metrics Server та отримав метрики CPU і RAM. Зберіг код, Dockerfile та YAML-маніфести для подальшого відтворення роботи.
