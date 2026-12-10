pipeline {
    agent any

    stages {
        stage('Checkout') {
            steps {
                checkout scm
            }
        }

        stage('AI Static & Security Gate (CodeGuard)') {
            steps {
                sh '''
                    BASE_REF="${CHANGE_TARGET ? "origin/${CHANGE_TARGET}" : 'HEAD~1'}"
                    php bin/review.php \
                        --base="${BASE_REF}" \
                        --head=HEAD \
                        --fail-on=high \
                        --format=junit \
                        --output=build/codeguard-junit.xml
                '''
            }
            post {
                always {
                    junit allowEmptyResults: true, testResults: 'build/codeguard-junit.xml'
                }
            }
        }
    }
}
