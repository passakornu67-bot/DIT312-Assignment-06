pipeline {
    agent any

    options {
        skipDefaultCheckout()
        disableConcurrentBuilds()
        timeout(time: 15, unit: 'MINUTES')
        buildDiscarder(logRotator(numToKeepStr: '10'))
        timestamps()
    }

    triggers {
        pollSCM('H/1 * * * *')
    }

    environment {
        COMPOSE_FILE = 'compose.yaml'
        COMPOSE_PROJECT_NAME = 'equipment-loans-ci-6703492'
        EQUIPMENT_APP_URL = 'http://127.0.0.1:8084/'
    }

    stages {
        stage('Checkout') {
            steps {
                checkout scm
            }
        }

        stage('Build and check') {
            steps {
                withCredentials([file(credentialsId: 'equipment-loans-compose-env', variable: 'EQUIPMENT_ENV_FILE')]) {
                    sh '''
                        set -eu
                        test -r "$EQUIPMENT_ENV_FILE"
                        docker compose --env-file "$EQUIPMENT_ENV_FILE" config --quiet
                        if ! docker buildx version >/dev/null 2>&1; then
                            export DOCKER_BUILDKIT=0
                        fi
                        docker compose --env-file "$EQUIPMENT_ENV_FILE" build web
                        docker compose --env-file "$EQUIPMENT_ENV_FILE" run --rm --no-deps --entrypoint sh web -ec '
                            php -l public/index.php
                            php -l src/app.php
                            php -l src/view.php
                        '
                    '''
                }
            }
        }

        stage('Deploy to Ubuntu VM') {
            steps {
                withCredentials([file(credentialsId: 'equipment-loans-compose-env', variable: 'EQUIPMENT_ENV_FILE')]) {
                    sh '''
                        set -eu
                        docker compose --env-file "$EQUIPMENT_ENV_FILE" up -d --no-build --wait --wait-timeout 180
                        docker compose --env-file "$EQUIPMENT_ENV_FILE" ps
                    '''
                }
            }
        }

        stage('Verify application') {
            steps {
                sh '''
                    set -eu
                    page=$(curl --fail --silent --show-error --retry 5 --retry-connrefused --retry-delay 2 "$EQUIPMENT_APP_URL")
                    printf '%s\\n' "$page" | grep -qF 'id="record-table"'
                '''
            }
        }
    }
}
