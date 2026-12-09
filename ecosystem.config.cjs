module.exports = {
  apps: [
    {
      name: 'yuma-motor',
      script: 'artisan',
      interpreter: 'php',
      args: 'serve --host=127.0.0.1 --port=9001',
      instances: 1,
      exec_mode: 'fork',
      error_file: '/home/ubuntu/logs/yuma-motor-error.log',
      out_file: '/home/ubuntu/logs/yuma-motor-out.log',
      env: {
        APP_ENV: 'production',
        APP_DEBUG: 'false'
      }
    }
  ]
};
